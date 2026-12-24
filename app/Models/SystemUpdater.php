<?php
/**
 * ============================================
 * EduSync - Model: SystemUpdater (ระบบตรวจสอบและอัปเดตระบบจาก GitHub)
 * ============================================
 * หน้าที่:
 *   - ตรวจสอบเวอร์ชัน/Commit/Tag ล่าสุดจาก GitHub (รองรับทั้ง Public และ Private Repo ผ่าน PAT เข้ารหัส AES-256-GCM)
 *   - เปรียบเทียบ Commit, สรุปการเปลี่ยนแปลงเป็นภาษาไทยแยกตามโมดูล EduSync และรายการไฟล์ที่จะเปลี่ยน
 *   - ดาวน์โหลด Archive ZIP จาก GitHub พร้อมรายงานความคืบหน้าแบบเรียลไทม์
 *   - สำรองเฉพาะไฟล์ที่จะถูกเขียนทับ (Selective Rollback Snapshot ZIP + manifest.json)
 *   - อัปเดตไฟล์แบบ Atomic Rename พร้อม Protected Path Shield (ห้ามทับ .env, .htaccess, uploads, logs, backups, data, vendor, tmp)
 *   - ล้าง OPcache และซิงค์ MongoDB Indexes อัตโนมัติหลังอัปเดต
 *   - ย้อนกลับ (1-Click Rollback) ไปยัง Snapshot ก่อนหน้าได้ทันที
 */

namespace App\Models;

use App\Core\Database;
use Throwable;
use ZipArchive;

class SystemUpdater
{
    private const DEFAULT_REPO    = 'AnuchitZaza303/edusync';
    private const DEFAULT_BRANCH  = 'main';
    private const MAX_SNAPSHOTS   = 10;
    private const MAX_HISTORY     = 50;
    private const MIN_FREE_MB     = 50;
    private const CHECK_CACHE_TTL = 15;

    /** ไฟล์สำคัญที่ห้ามเขียนทับและห้ามลบในทุกกรณี (Hard-coded Shield) */
    private const PROTECTED_EXACT = [
        '.env',
        '.env.local',
        '.env.production',
        '.env.staging',
        '.htaccess',
        'nginx.conf',
        'php_errors.log',
    ];

    /** โฟลเดอร์ข้อมูล/รันไทม์ที่ห้ามเขียนทับและห้ามลบในทุกกรณี */
    private const PROTECTED_PREFIXES = [
        'assets/uploads/',
        'backups/',
        'logs/',
        'tmp/',
        'data/',
        'updates/',
        'vendor/',
        'node_modules/',
        '.git/',
        '.vscode/',
        '.idea/',
    ];

    /** ไฟล์หลักที่ต้องมีใน ZIP เพื่อยืนยันว่าเป็นโปรเจกต์ EduSync จริง ไม่ใช่ไฟล์เสีย */
    private const REQUIRED_SENTINELS = [
        'index.php',
        'routes/web.php',
        'app/Core/Router.php',
    ];

    private string $baseDir;
    private string $backupDir;
    private string $tmpDir;
    private string $dataDir;
    private string $stateFile;
    private string $historyFile;
    private string $lockFile;
    private string $maintenanceFile;
    private string $checkCacheFile;

    public function __construct(?string $baseDir = null)
    {
        $this->baseDir         = rtrim(str_replace('\\', '/', $baseDir ?: (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2))), '/');
        $this->backupDir       = $this->baseDir . '/backups/updates';
        $this->tmpDir          = $this->baseDir . '/tmp';
        $this->dataDir         = $this->baseDir . '/data';
        $this->stateFile       = $this->dataDir . '/update_state.json';
        $this->historyFile     = $this->dataDir . '/update_history.json';
        $this->lockFile        = $this->tmpDir . '/update.lock';
        $this->maintenanceFile = $this->tmpDir . '/maintenance.flag';
        $this->checkCacheFile  = $this->tmpDir . '/update_check_cache.json';
    }

    /**
     * รายการไฟล์/โฟลเดอร์ที่ระบบป้องกันอัตโนมัติ (สำหรับแสดงในหน้า UI)
     */
    public static function getBuiltInProtectedList(): array
    {
        return array_merge(self::PROTECTED_EXACT, self::PROTECTED_PREFIXES);
    }

    /**
     * อ่านการตั้งค่าระบบอัปเดตทั้งหมด (ไม่คืนค่า Token จริงไปยัง Browser)
     */
    public function getConfig(bool $includeSecret = false): array
    {
        $settings = [];
        try {
            $settings = SystemSetting::getAll();
        } catch (Throwable $e) {
            $settings = [];
        }

        $envRepo   = trim((string)(getenv('GITHUB_UPDATE_REPO') ?: ''));
        $envBranch = trim((string)(getenv('GITHUB_UPDATE_BRANCH') ?: ''));
        $envToken  = trim((string)(getenv('GITHUB_UPDATE_TOKEN') ?: ''));

        $repo = $envRepo !== '' ? $envRepo : trim((string)($settings['update_github_repo'] ?? self::DEFAULT_REPO));
        if ($repo === '') {
            $repo = self::DEFAULT_REPO;
        }
        $branch = $envBranch !== '' ? $envBranch : trim((string)($settings['update_github_branch'] ?? self::DEFAULT_BRANCH));
        if ($branch === '') {
            $branch = self::DEFAULT_BRANCH;
        }

        $tokenSource = 'none';
        $plainToken  = '';
        if ($envToken !== '') {
            $plainToken  = $envToken;
            $tokenSource = 'env';
        } elseif (!empty($settings['update_github_token'])) {
            $decrypted = $this->decryptSecret((string)$settings['update_github_token']);
            if ($decrypted !== '') {
                $plainToken  = $decrypted;
                $tokenSource = 'db';
            }
        }

        $rawExcludes = isset($settings['update_exclude_paths']) ? (string)$settings['update_exclude_paths'] : '';
        $excludeList = $this->parseExcludeLines($rawExcludes);
        $autoMigrate = !isset($settings['update_auto_migrate']) || (string)$settings['update_auto_migrate'] !== '0';

        $result = [
            'repo'              => $repo,
            'branch'            => $branch,
            'has_token'         => ($plainToken !== ''),
            'token_source'      => $tokenSource,
            'token_masked'      => $this->maskToken($plainToken),
            'exclude_paths_raw' => implode("\n", $excludeList),
            'exclude_paths'     => $excludeList,
            'auto_migrate'      => $autoMigrate,
            'site_version'      => (string)($settings['site_version'] ?? ''),
            'last_update_time'  => (string)($settings['last_update_time'] ?? ''),
        ];

        if ($includeSecret) {
            $result['token'] = $plainToken;
        }
        return $result;
    }

    /**
     * บันทึกการตั้งค่าระบบอัปเดต (Repo, Branch, Token, Custom Excludes, Auto-Index Sync)
     */
    public function saveConfig(array $input): array
    {
        $repo = trim((string)($input['repo'] ?? self::DEFAULT_REPO));
        if (!preg_match('/^[A-Za-z0-9_.\-]+\/[A-Za-z0-9_.\-]+$/', $repo)) {
            return ['status' => false, 'message' => 'รูปแบบ Repository ไม่ถูกต้อง (ตัวอย่างที่ถูก: owner/repo-name)'];
        }

        $branch = trim((string)($input['branch'] ?? self::DEFAULT_BRANCH));
        if (!preg_match('/^[A-Za-z0-9_.\-\/]{1,100}$/', $branch) || strpos($branch, '..') !== false) {
            return ['status' => false, 'message' => 'ชื่อ Branch ไม่ถูกต้อง'];
        }

        $autoMigrate = !empty($input['auto_migrate']) && $input['auto_migrate'] !== '0' && $input['auto_migrate'] !== 'false' ? '1' : '0';
        $excludeList = $this->parseExcludeLines((string)($input['exclude_paths'] ?? ''));

        SystemSetting::updateSetting('update_github_repo', $repo);
        SystemSetting::updateSetting('update_github_branch', $branch);
        SystemSetting::updateSetting('update_auto_migrate', $autoMigrate);
        SystemSetting::updateSetting('update_exclude_paths', implode("\n", $excludeList));

        if (!empty($input['clear_token']) && ($input['clear_token'] === '1' || $input['clear_token'] === true)) {
            SystemSetting::updateSetting('update_github_token', '');
        } elseif (isset($input['token']) && trim((string)$input['token']) !== '') {
            $rawToken = trim((string)$input['token']);
            if (strlen($rawToken) < 10 || preg_match('/\s/', $rawToken)) {
                return ['status' => false, 'message' => 'รูปแบบ GitHub Token ไม่ถูกต้อง (ต้องไม่มีช่องว่าง)'];
            }
            SystemSetting::updateSetting('update_github_token', $this->encryptSecret($rawToken));
        }

        $this->clearCheckCache();

        return [
            'status'  => true,
            'message' => 'บันทึกการตั้งค่าระบบอัปเดตเรียบร้อยแล้ว',
            'config'  => $this->getConfig(false),
        ];
    }

    /**
     * ตรวจสอบความพร้อมของเซิร์ฟเวอร์ (Environment & Permissions Health Check)
     */
    public function getEnvironmentStatus(): array
    {
        $freeBytes = @disk_free_space($this->baseDir);
        $freeMb    = ($freeBytes !== false) ? round($freeBytes / 1048576, 1) : null;

        $this->ensureRuntimeDirs();

        $subDirsToCheck = ['app', 'views', 'routes', 'assets'];
        $unwritableSub  = [];
        foreach ($subDirsToCheck as $sd) {
            $p = $this->baseDir . '/' . $sd;
            if (is_dir($p) && !is_writable($p)) {
                $unwritableSub[] = $sd;
            }
        }
        $rootWritable = is_writable($this->baseDir) && empty($unwritableSub);

        $checks = [
            'php_version' => [
                'label'  => 'PHP Version',
                'ok'     => version_compare(PHP_VERSION, '8.0.0', '>='),
                'detail' => 'PHP ' . PHP_VERSION,
            ],
            'curl' => [
                'label'  => 'PHP cURL Extension',
                'ok'     => extension_loaded('curl'),
                'detail' => extension_loaded('curl') ? 'พร้อมใช้งาน' : 'ไม่ได้เปิดใช้งาน (จำเป็นสำหรับดึงข้อมูล GitHub)',
            ],
            'zip' => [
                'label'  => 'PHP ZipArchive',
                'ok'     => class_exists('ZipArchive'),
                'detail' => class_exists('ZipArchive') ? 'พร้อมใช้งาน' : 'ไม่ได้เปิดใช้งาน (จำเป็นสำหรับแตกไฟล์และสำรองข้อมูล)',
            ],
            'writable_root' => [
                'label'  => 'สิทธิ์เขียนโฟลเดอร์โปรเจกต์',
                'ok'     => $rootWritable,
                'detail' => $rootWritable
                    ? 'เขียนได้ปกติ (root, app, views, routes, assets)'
                    : (!is_writable($this->baseDir)
                        ? 'ไม่มีสิทธิ์เขียน (' . $this->baseDir . ')'
                        : 'ไม่มีสิทธิ์เขียนโฟลเดอร์: ' . implode(', ', $unwritableSub)),
            ],
            'writable_backup' => [
                'label'  => 'สิทธิ์เขียนโฟลเดอร์สำรอง (backups/updates)',
                'ok'     => is_dir($this->backupDir) && is_writable($this->backupDir),
                'detail' => (is_dir($this->backupDir) && is_writable($this->backupDir)) ? 'พร้อมใช้งาน' : 'ไม่สามารถเขียน backups/updates ได้',
            ],
            'disk_space' => [
                'label'  => 'พื้นที่ดิสก์คงเหลือ',
                'ok'     => ($freeMb === null || $freeMb >= self::MIN_FREE_MB),
                'detail' => ($freeMb !== null) ? number_format($freeMb, 1) . ' MB' : 'ไม่ทราบ',
            ],
            'opcache' => [
                'label'  => 'PHP OPcache Reset',
                'ok'     => true,
                'detail' => function_exists('opcache_reset') ? 'รองรับล้างแคชอัตโนมัติ' : 'ไม่ได้เปิด OPcache (ไม่ต้องล้าง)',
            ],
        ];

        $allReady = $checks['curl']['ok']
            && $checks['zip']['ok']
            && $checks['writable_root']['ok']
            && $checks['writable_backup']['ok']
            && $checks['disk_space']['ok'];

        return [
            'ready'       => $allReady,
            'free_mb'     => $freeMb,
            'is_locked'   => $this->isUpdateLocked(),
            'has_git_dir' => is_dir($this->baseDir . '/.git'),
            'base_dir'    => $this->baseDir,
            'checks'      => $checks,
        ];
    }

    /**
     * อ่านสถานะเวอร์ชันปัจจุบันที่ติดตั้งอยู่บนเซิร์ฟเวอร์นี้
     */
    public function getCurrentState(): array
    {
        $state = [];
        if (is_file($this->stateFile)) {
            $decoded = json_decode((string)@file_get_contents($this->stateFile), true);
            if (is_array($decoded)) {
                $state = $decoded;
            }
        }

        $gitInfo = $this->readLocalGitHead();
        if (empty($state['commit_sha']) && !empty($gitInfo['sha'])) {
            $state['commit_sha'] = $gitInfo['sha'];
            $state['short_sha']  = substr($gitInfo['sha'], 0, 7);
            $state['branch']     = $gitInfo['branch'] ?: self::DEFAULT_BRANCH;
            $state['source']     = 'local_git';
        }

        return [
            'commit_sha'     => (string)($state['commit_sha'] ?? ''),
            'short_sha'      => (string)($state['short_sha'] ?? (!empty($state['commit_sha']) ? substr((string)$state['commit_sha'], 0, 7) : '')),
            'branch'         => (string)($state['branch'] ?? ($gitInfo['branch'] ?? self::DEFAULT_BRANCH)),
            'tag'            => (string)($state['tag'] ?? ''),
            'commit_message' => (string)($state['commit_message'] ?? ''),
            'updated_at'     => (string)($state['updated_at'] ?? ''),
            'updated_by'     => (string)($state['updated_by'] ?? ''),
            'source'         => (string)($state['source'] ?? 'unknown'),
        ];
    }

    /**
     * ดึงข้อมูลภาพรวมทั้งหมดสำหรับหน้าตั้งค่า > อัปเดตระบบ
     */
    public function getOverviewData(): array
    {
        return [
            'config'      => $this->getConfig(false),
            'current'     => $this->getCurrentState(),
            'environment' => $this->getEnvironmentStatus(),
            'snapshots'   => $this->listSnapshots(),
            'history'     => $this->getUpdateHistory(),
            'protected'   => self::getBuiltInProtectedList(),
        ];
    }

    /**
     * ตรวจสอบอัปเดตแบบเบาพร้อมแคชฝั่งเซิร์ฟเวอร์ (15 วินาที) สำหรับแจ้งเตือน Admin อัตโนมัติทุกหน้า
     */
    public function checkForUpdatesNotification(bool $forceFresh = false): array
    {
        $cfg      = $this->getConfig(true);
        $current  = $this->getCurrentState();
        $cacheKey = $cfg['repo'] . '@' . $cfg['branch'] . '|' . ($current['commit_sha'] ?: 'none') . '|' . ($cfg['has_token'] ? '1' : '0');

        if (!$forceFresh && is_file($this->checkCacheFile)) {
            $cached = json_decode((string)@file_get_contents($this->checkCacheFile), true);
            if (is_array($cached)
                && ($cached['_cache_key'] ?? '') === $cacheKey
                && isset($cached['_cached_at'])
                && (time() - (int)$cached['_cached_at']) < self::CHECK_CACHE_TTL
            ) {
                $out = $cached;
                unset($out['_cache_key'], $out['_cached_at']);
                $out['from_cache'] = true;
                return $out;
            }
        }

        $repo   = $cfg['repo'];
        $branch = $cfg['branch'];
        $token  = $cfg['token'];

        $commitRes = $this->githubApiRequest("/repos/{$repo}/commits/" . rawurlencode($branch), $token);
        if (!$commitRes['ok']) {
            $payload = [
                'status'     => true,
                'has_update' => false,
                'configured' => $cfg['has_token'],
                'error'      => $commitRes['error'],
                'current'    => $current,
                'checked_at' => date('Y-m-d H:i:s'),
                'from_cache' => false,
            ];
            $this->saveCheckCache($cacheKey, $payload);
            return $payload;
        }

        $remoteData   = $commitRes['data'];
        $remoteSha    = (string)($remoteData['sha'] ?? '');
        $remoteShort  = substr($remoteSha, 0, 7);
        $remoteMsg    = strtok(trim((string)($remoteData['commit']['message'] ?? '')), "\n") ?: '';
        $remoteAuthor = (string)($remoteData['commit']['author']['name'] ?? ($remoteData['author']['login'] ?? 'GitHub'));
        $remoteDate   = $this->formatBangkokDate((string)($remoteData['commit']['committer']['date'] ?? ($remoteData['commit']['author']['date'] ?? '')));

        $localSha     = $current['commit_sha'];
        $hasUpdate    = ($remoteSha !== '' && ($localSha === '' || strcasecmp($localSha, $remoteSha) !== 0));
        $aheadBy      = 0;
        $rawCommits   = [];
        $changedFiles = [];

        if ($hasUpdate && $localSha !== '') {
            $cmpRes = $this->githubApiRequest(
                "/repos/{$repo}/compare/" . rawurlencode($localSha) . '...' . rawurlencode($remoteSha),
                $token
            );
            if ($cmpRes['ok'] && is_array($cmpRes['data'])) {
                $cmpStatus = (string)($cmpRes['data']['status'] ?? 'ahead');
                $aheadBy   = (int)($cmpRes['data']['ahead_by'] ?? 0);
                if ($cmpStatus === 'identical' || $cmpStatus === 'behind') {
                    $hasUpdate = false;
                } else {
                    foreach (array_reverse($cmpRes['data']['commits'] ?? []) as $c) {
                        $fullMsg = trim((string)($c['commit']['message'] ?? ''));
                        $rawCommits[] = [
                            'sha'          => (string)($c['sha'] ?? ''),
                            'short_sha'    => substr((string)($c['sha'] ?? ''), 0, 7),
                            'message'      => strtok($fullMsg, "\n") ?: '',
                            'full_message' => $fullMsg,
                            'author'       => (string)($c['commit']['author']['name'] ?? ($c['author']['login'] ?? '')),
                            'date'         => $this->formatBangkokDate((string)($c['commit']['committer']['date'] ?? '')),
                        ];
                    }
                    foreach (($cmpRes['data']['files'] ?? []) as $f) {
                        $fname = ltrim(str_replace('\\', '/', (string)($f['filename'] ?? '')), '/');
                        if ($fname === '') continue;
                        $changedFiles[] = [
                            'filename'  => $fname,
                            'status'    => (string)($f['status'] ?? 'modified'),
                            'additions' => (int)($f['additions'] ?? 0),
                            'deletions' => (int)($f['deletions'] ?? 0),
                            'protected' => $this->isProtectedPath($fname, $cfg['exclude_paths']),
                        ];
                    }
                }
            }
        }

        if ($hasUpdate && empty($rawCommits)) {
            $fullRemoteMsg = trim((string)($remoteData['commit']['message'] ?? ''));
            $rawCommits[] = [
                'sha'          => $remoteSha,
                'short_sha'    => $remoteShort,
                'message'      => $remoteMsg,
                'full_message' => $fullRemoteMsg,
                'author'       => $remoteAuthor,
                'date'         => $remoteDate,
            ];
        }

        $thaiSummary = $hasUpdate ? $this->buildThaiChangeSummary($rawCommits, $changedFiles) : null;

        $payload = [
            'status'       => true,
            'configured'   => true,
            'has_update'   => $hasUpdate,
            'ahead_by'     => $aheadBy,
            'repo'         => $repo,
            'branch'       => $branch,
            'current'      => [
                'commit_sha'   => $localSha,
                'short_sha'    => $current['short_sha'],
                'site_version' => $cfg['site_version'],
            ],
            'remote'       => [
                'sha'          => $remoteSha,
                'short_sha'    => $remoteShort,
                'next_version' => $this->buildVersionString($remoteShort, $branch, $branch),
                'message'      => $remoteMsg,
                'author'       => $remoteAuthor,
                'date_local'   => $remoteDate,
            ],
            'thai_summary' => $thaiSummary,
            'checked_at'   => date('Y-m-d H:i:s'),
            'from_cache'   => false,
        ];

        $this->saveCheckCache($cacheKey, $payload);
        return $payload;
    }

    /**
     * สร้างเลขเวอร์ชันจากรหัส Commit Push ของ GitHub (หรือ Tag)
     */
    public function buildVersionString(string $shortSha, string $targetRef = '', string $defaultBranch = self::DEFAULT_BRANCH): string
    {
        $sha = trim($shortSha);
        $ref = trim($targetRef);
        if ($ref !== '' && $ref !== $defaultBranch && strcasecmp($ref, $sha) !== 0) {
            $cleanTag = ltrim($ref, 'vV');
            return $sha !== '' ? "{$cleanTag} ({$sha})" : $cleanTag;
        }
        return $sha !== '' ? $sha : '1.0';
    }

    /**
     * ตรวจสอบอัปเดตล่าสุดจาก GitHub (Commit ล่าสุด, Tags, Changelog และรายการไฟล์ที่จะเปลี่ยน)
     */
    public function checkForUpdates(?string $overrideRef = null): array
    {
        $cfg     = $this->getConfig(true);
        $repo    = $cfg['repo'];
        $branch  = ($overrideRef !== null && trim($overrideRef) !== '') ? trim($overrideRef) : $cfg['branch'];
        $token   = $cfg['token'];
        $current = $this->getCurrentState();

        if (!preg_match('/^[A-Za-z0-9_.\-\/]{1,100}$/', $branch) || strpos($branch, '..') !== false) {
            return ['status' => false, 'message' => 'ชื่อ Branch หรือ Tag ไม่ถูกต้อง'];
        }

        $commitRes = $this->githubApiRequest("/repos/{$repo}/commits/" . rawurlencode($branch), $token);
        if (!$commitRes['ok']) {
            return [
                'status'      => false,
                'http_code'   => $commitRes['http_code'],
                'needs_token' => in_array($commitRes['http_code'], [401, 403, 404], true) && !$cfg['has_token'],
                'message'     => $commitRes['error'],
                'current'     => $current,
            ];
        }

        $remoteData   = $commitRes['data'];
        $remoteSha    = (string)($remoteData['sha'] ?? '');
        $remoteShort  = substr($remoteSha, 0, 7);
        $remoteMsg    = trim((string)($remoteData['commit']['message'] ?? ''));
        $remoteAuthor = (string)($remoteData['commit']['author']['name'] ?? ($remoteData['author']['login'] ?? 'GitHub'));
        $remoteDate   = (string)($remoteData['commit']['committer']['date'] ?? ($remoteData['commit']['author']['date'] ?? ''));
        $remoteUrl    = (string)($remoteData['html_url'] ?? '');

        $tags = [];
        $tagsRes = $this->githubApiRequest("/repos/{$repo}/tags?per_page=10", $token);
        if ($tagsRes['ok'] && is_array($tagsRes['data'])) {
            foreach ($tagsRes['data'] as $t) {
                $tName = (string)($t['name'] ?? '');
                $tSha  = (string)($t['commit']['sha'] ?? '');
                if ($tName !== '') {
                    $tags[] = [
                        'name'      => $tName,
                        'sha'       => $tSha,
                        'short_sha' => substr($tSha, 0, 7),
                    ];
                }
            }
        }

        $localSha        = $current['commit_sha'];
        $hasUpdate       = ($localSha === '' || strcasecmp($localSha, $remoteSha) !== 0);
        $compareStatus   = ($localSha === '') ? 'unknown_local' : ($hasUpdate ? 'ahead' : 'identical');
        $aheadBy         = 0;
        $commits         = [];
        $changedFiles    = [];
        $protectedCount  = 0;
        $applicableCount = 0;

        if ($localSha !== '' && $hasUpdate) {
            $cmpRes = $this->githubApiRequest(
                "/repos/{$repo}/compare/" . rawurlencode($localSha) . '...' . rawurlencode($remoteSha),
                $token
            );
            if ($cmpRes['ok'] && is_array($cmpRes['data'])) {
                $cmp = $cmpRes['data'];
                $compareStatus = (string)($cmp['status'] ?? 'ahead');
                $aheadBy       = (int)($cmp['ahead_by'] ?? 0);
                if ($compareStatus === 'identical') {
                    $hasUpdate = false;
                }
                foreach (array_reverse($cmp['commits'] ?? []) as $c) {
                    $fullMsg = trim((string)($c['commit']['message'] ?? ''));
                    $commits[] = [
                        'sha'          => (string)($c['sha'] ?? ''),
                        'short_sha'    => substr((string)($c['sha'] ?? ''), 0, 7),
                        'message'      => strtok($fullMsg, "\n") ?: '',
                        'full_message' => $fullMsg,
                        'author'       => (string)($c['commit']['author']['name'] ?? ($c['author']['login'] ?? '')),
                        'date'         => $this->formatBangkokDate((string)($c['commit']['committer']['date'] ?? '')),
                    ];
                }
                foreach (($cmp['files'] ?? []) as $f) {
                    $fname = ltrim(str_replace('\\', '/', (string)($f['filename'] ?? '')), '/');
                    if ($fname === '') continue;
                    $isProt = $this->isProtectedPath($fname, $cfg['exclude_paths']);
                    if ($isProt) {
                        $protectedCount++;
                    } else {
                        $applicableCount++;
                    }
                    $changedFiles[] = [
                        'filename'  => $fname,
                        'status'    => (string)($f['status'] ?? 'modified'),
                        'additions' => (int)($f['additions'] ?? 0),
                        'deletions' => (int)($f['deletions'] ?? 0),
                        'protected' => $isProt,
                    ];
                }
            }
        }

        if (empty($commits)) {
            $listRes = $this->githubApiRequest("/repos/{$repo}/commits?sha=" . rawurlencode($branch) . '&per_page=8', $token);
            if ($listRes['ok'] && is_array($listRes['data'])) {
                foreach ($listRes['data'] as $c) {
                    $fullMsg = trim((string)($c['commit']['message'] ?? ''));
                    $commits[] = [
                        'sha'          => (string)($c['sha'] ?? ''),
                        'short_sha'    => substr((string)($c['sha'] ?? ''), 0, 7),
                        'message'      => strtok($fullMsg, "\n") ?: '',
                        'full_message' => $fullMsg,
                        'author'       => (string)($c['commit']['author']['name'] ?? ($c['author']['login'] ?? '')),
                        'date'         => $this->formatBangkokDate((string)($c['commit']['committer']['date'] ?? '')),
                    ];
                }
            }
        }

        $thaiSummary = $this->buildThaiChangeSummary($commits, $changedFiles);

        return [
            'status'          => true,
            'checked_at'      => date('Y-m-d H:i:s'),
            'repo'            => $repo,
            'branch'          => $branch,
            'current'         => $current,
            'remote'          => [
                'sha'          => $remoteSha,
                'short_sha'    => $remoteShort,
                'next_version' => $this->buildVersionString($remoteShort, $branch, $cfg['branch']),
                'message'      => strtok($remoteMsg, "\n") ?: $remoteMsg,
                'full_message' => $remoteMsg,
                'author'       => $remoteAuthor,
                'date_iso'     => $remoteDate,
                'date_local'   => $this->formatBangkokDate($remoteDate),
                'html_url'     => $remoteUrl,
            ],
            'has_update'       => $hasUpdate,
            'compare_status'   => $compareStatus,
            'ahead_by'         => $aheadBy,
            'commits'          => $commits,
            'changed_files'    => $changedFiles,
            'applicable_files' => $applicableCount,
            'protected_files'  => $protectedCount,
            'thai_summary'     => $thaiSummary,
            'tags'             => $tags,
            'rate_limit'       => $commitRes['rate_limit'] ?? null,
        ];
    }

    /**
     * ดำเนินการอัปเดตระบบจาก GitHub (ดาวน์โหลด ZIP -> สำรองไฟล์เดิม -> สลับไฟล์แบบปลอดภัย -> ล้าง OPcache -> ซิงค์ Indexes)
     */
    public function applyUpdate(?string $targetRef = null, string $updatedBy = 'Admin', ?string $jobId = null): array
    {
        $startedAt = microtime(true);
        @set_time_limit(300);

        $safeJobId = $this->sanitizeJobId($jobId);
        $tracker   = $this->createProgressTracker($safeJobId, 'update', $this->getUpdateStepDefinitions());
        $this->cleanupOldProgressFiles();

        $tracker('running', 3, 1, 'กำลังตรวจสอบความพร้อมของเซิร์ฟเวอร์...', 'ตรวจ cURL, ZipArchive, สิทธิ์เขียนไฟล์ และพื้นที่ดิสก์', [1 => ['active', 'กำลังตรวจสอบ...']]);

        $env = $this->getEnvironmentStatus();
        if (!$env['ready']) {
            $errMsg = 'เซิร์ฟเวอร์ยังไม่พร้อมสำหรับอัปเดต กรุณาตรวจสอบรายการความพร้อม (cURL, ZipArchive, สิทธิ์เขียนไฟล์ หรือพื้นที่ดิสก์)';
            $tracker('error', 5, 1, 'เซิร์ฟเวอร์ยังไม่พร้อมสำหรับอัปเดต', $errMsg, [1 => ['error', 'ไม่ผ่านเกณฑ์ความพร้อม']]);
            return [
                'status'  => false,
                'message' => $errMsg,
                'checks'  => $env['checks'],
            ];
        }

        $cfg   = $this->getConfig(true);
        $repo  = $cfg['repo'];
        $ref   = ($targetRef !== null && trim($targetRef) !== '') ? trim($targetRef) : $cfg['branch'];
        $token = $cfg['token'];

        if (!preg_match('/^[A-Za-z0-9_.\-\/]{1,100}$/', $ref) || strpos($ref, '..') !== false) {
            $errMsg = 'ชื่อ Branch หรือ Tag เป้าหมายไม่ถูกต้อง';
            $tracker('error', 5, 1, 'ข้อมูลเป้าหมายไม่ถูกต้อง', $errMsg, [1 => ['error', $errMsg]]);
            return ['status' => false, 'message' => $errMsg];
        }

        $lockHandle = $this->acquireLock();
        if (!$lockHandle) {
            $errMsg = 'กำลังมีการอัปเดตหรือย้อนกลับระบบทำงานอยู่ กรุณารอสักครู่แล้วลองใหม่';
            $tracker('error', 5, 1, 'มีงานอัปเดตอื่นกำลังทำงานอยู่', $errMsg, [1 => ['error', 'ถูกล็อกชั่วคราว']]);
            return ['status' => false, 'message' => $errMsg];
        }

        $tracker('running', 8, 2, 'กำลังเชื่อมต่อ GitHub เพื่อตรวจสอบเวอร์ชันล่าสุด...', "Repository: {$repo} ({$ref})", [
            1 => ['done', 'พร้อมใช้งาน'],
            2 => ['active', "กำลังดึงข้อมูล {$ref}..."],
        ]);

        $downloadZip = $this->tmpDir . '/update_dl_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.zip';

        try {
            $commitRes = $this->githubApiRequest("/repos/{$repo}/commits/" . rawurlencode($ref), $token);
            if (!$commitRes['ok']) {
                $tracker('error', 10, 2, 'ตรวจสอบเวอร์ชันจาก GitHub ไม่สำเร็จ', $commitRes['error'], [
                    2 => ['error', $commitRes['error']],
                ]);
                return ['status' => false, 'message' => $commitRes['error']];
            }
            $remoteSha   = (string)($commitRes['data']['sha'] ?? '');
            $remoteShort = substr($remoteSha, 0, 7);
            $remoteMsg   = strtok(trim((string)($commitRes['data']['commit']['message'] ?? '')), "\n") ?: '';

            $tracker('running', 14, 3, 'กำลังดาวน์โหลดแพ็กเกจอัปเดตจาก GitHub...', "กำลังเริ่มดาวน์โหลดเวอร์ชัน {$remoteShort} ({$ref})", [
                2 => ['done', "{$ref} ({$remoteShort})"],
                3 => ['active', 'กำลังเชื่อมต่อไฟล์ดาวน์โหลด...'],
            ]);

            $dlUrl = "https://api.github.com/repos/{$repo}/zipball/" . rawurlencode($ref);
            $lastDlReport = 0.0;
            $dlRes = $this->downloadFile($dlUrl, $downloadZip, $token, function (int $dlNow, int $dlTotal) use ($tracker, &$lastDlReport) {
                $now = microtime(true);
                if (($now - $lastDlReport) < 0.18 && ($dlTotal <= 0 || $dlNow < $dlTotal)) {
                    return;
                }
                $lastDlReport = $now;
                if ($dlTotal > 0) {
                    $ratio  = min(1.0, max(0.0, $dlNow / $dlTotal));
                    $pct    = 14 + (int)round($ratio * 30);
                    $subPct = (int)round($ratio * 100);
                    $detail = sprintf('ดาวน์โหลดแล้ว %s / %s (%d%%)', $this->formatBytes($dlNow), $this->formatBytes($dlTotal), $subPct);
                } else {
                    $smooth = 1.0 - exp(-$dlNow / 4500000.0);
                    $pct    = 15 + min(27, (int)round($smooth * 27));
                    $detail = 'ดาวน์โหลดแล้ว ' . $this->formatBytes($dlNow) . '...';
                }
                $tracker('running', $pct, 3, 'กำลังดาวน์โหลดแพ็กเกจอัปเดตจาก GitHub...', $detail, [
                    3 => ['active', $detail],
                ], ['download_bytes' => $dlNow, 'download_total' => $dlTotal]);
            });

            if (!$dlRes['ok']) {
                $errMsg = 'ดาวน์โหลดแพ็กเกจอัปเดตจาก GitHub ไม่สำเร็จ: ' . $dlRes['error'];
                $tracker('error', 20, 3, 'ดาวน์โหลดแพ็กเกจไม่สำเร็จ', $errMsg, [
                    3 => ['error', $dlRes['error']],
                ]);
                return ['status' => false, 'message' => $errMsg];
            }

            $dlSizeLabel = $this->formatBytes((int)($dlRes['size'] ?? 0));
            $tracker('running', 44, 4, 'ดาวน์โหลดสำเร็จ กำลังแตกไฟล์และตรวจสอบความเปลี่ยนแปลง...', "ขนาดแพ็กเกจ {$dlSizeLabel}", [
                3 => ['done', $dlSizeLabel],
                4 => ['active', 'กำลังเปิดไฟล์ ZIP...'],
            ], ['download_bytes' => (int)($dlRes['size'] ?? 0), 'download_total' => (int)($dlRes['size'] ?? 0)]);

            return $this->applyFromLocalZip($downloadZip, [
                'repo'                => $repo,
                'target_ref'          => $ref,
                'to_sha'              => $remoteSha,
                'to_short'            => $remoteShort,
                'to_message'          => $remoteMsg,
                'download_size_label' => $dlSizeLabel,
            ], $updatedBy, $startedAt, $tracker);
        } catch (Throwable $e) {
            $tracker('error', 0, 0, 'เกิดข้อผิดพลาดระหว่างอัปเดตระบบ', $e->getMessage());
            throw $e;
        } finally {
            if (is_file($downloadZip)) {
                @unlink($downloadZip);
            }
            $this->releaseLock($lockHandle);
        }
    }

    /**
     * ประมวลผลและติดตั้งไฟล์จากแพ็กเกจ ZIP (ใช้ได้ทั้งจากการดาวน์โหลด GitHub และการทดสอบ)
     */
    public function applyFromLocalZip(
        string $zipPath,
        array $meta,
        string $updatedBy = 'Admin',
        ?float $startedAt = null,
        ?callable $tracker = null,
        ?string $jobId = null
    ): array {
        $startedAt = $startedAt ?? microtime(true);
        if ($tracker === null) {
            $safeJobId = $this->sanitizeJobId($jobId);
            $tracker   = $this->createProgressTracker($safeJobId, 'update', $this->getUpdateStepDefinitions());
        }
        $cfg         = $this->getConfig(false);
        $repo        = (string)($meta['repo'] ?? $cfg['repo']);
        $ref         = (string)($meta['target_ref'] ?? $cfg['branch']);
        $remoteSha   = (string)($meta['to_sha'] ?? '');
        $remoteShort = (string)($meta['to_short'] ?? ($remoteSha !== '' ? substr($remoteSha, 0, 7) : 'local'));
        $remoteMsg   = (string)($meta['to_message'] ?? '');

        $dlDoneLbl = !empty($meta['download_size_label']) ? (string)$meta['download_size_label'] : 'ดาวน์โหลดแล้ว';
        $tracker('running', 45, 4, 'กำลังแตกไฟล์และตรวจสอบโครงสร้างแพ็กเกจ...', 'ตรวจสอบความสมบูรณ์ของไฟล์ ZIP และไฟล์ป้องกัน', [
            1 => ['done', 'พร้อมใช้งาน'],
            2 => ['done', "{$ref} ({$remoteShort})"],
            3 => ['done', $dlDoneLbl],
            4 => ['active', 'กำลังอ่านโครงสร้าง ZIP...'],
        ]);

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            $errMsg = 'ไม่สามารถเปิดไฟล์ ZIP ที่ดาวน์โหลดมาได้ (ไฟล์อาจเสียหาย)';
            $tracker('error', 46, 4, 'ไม่สามารถเปิดไฟล์แพ็กเกจ ZIP ได้', $errMsg, [4 => ['error', 'ไฟล์ ZIP เสียหาย']]);
            return ['status' => false, 'message' => $errMsg];
        }

        $rootPrefix = $this->detectZipRootPrefix($zip);
        if ($rootPrefix === null) {
            $zip->close();
            $errMsg = 'โครงสร้างไฟล์ ZIP จาก GitHub ไม่ถูกต้อง';
            $tracker('error', 46, 4, 'โครงสร้างไฟล์ ZIP ไม่ถูกต้อง', $errMsg, [4 => ['error', $errMsg]]);
            return ['status' => false, 'message' => $errMsg];
        }

        $sentinelsFound = [];
        $entries        = [];
        $skippedProt    = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (!is_array($stat)) continue;
            $entryName = str_replace('\\', '/', (string)$stat['name']);

            if (substr($entryName, -1) === '/') continue;
            if ($rootPrefix !== '' && strpos($entryName, $rootPrefix) !== 0) continue;

            $relPath = substr($entryName, strlen($rootPrefix));
            if (!$this->isSafeRelativePath($relPath)) continue;

            if (isset($stat['external_attributes'])) {
                $unixMode = ($stat['external_attributes'] >> 16) & 0170000;
                if ($unixMode === 0120000) continue;
            }

            if (in_array($relPath, self::REQUIRED_SENTINELS, true)) {
                $sentinelsFound[$relPath] = true;
            }

            if ($this->isProtectedPath($relPath, $cfg['exclude_paths'])) {
                $skippedProt[] = $relPath;
                continue;
            }

            $entries[$relPath] = $i;
        }

        if (count($sentinelsFound) !== count(self::REQUIRED_SENTINELS)) {
            $zip->close();
            $errMsg = 'แพ็กเกจที่ดาวน์โหลดมาไม่ครบไฟล์หลักของระบบ (index.php / routes/web.php / app/Core/Router.php) — ยกเลิกการอัปเดตเพื่อความปลอดภัย';
            $tracker('error', 48, 4, 'แพ็กเกจไม่ครบไฟล์หลักของระบบ', $errMsg, [4 => ['error', 'ไม่พบไฟล์หลักของระบบ']]);
            return ['status' => false, 'message' => $errMsg];
        }

        $filesToUpdate  = [];
        $filesToAdd     = [];
        $unchangedCount = 0;
        $totalEntries   = max(1, count($entries));
        $scannedCount   = 0;
        $lastScanReport = 0.0;

        foreach ($entries as $relPath => $zipIdx) {
            $scannedCount++;
            $destPath = $this->baseDir . '/' . $relPath;
            $content  = $zip->getFromIndex($zipIdx);
            if ($content === false) {
                $zip->close();
                $errMsg = "อ่านไฟล์ {$relPath} จากแพ็กเกจอัปเดตไม่สำเร็จ";
                $tracker('error', 52, 4, 'อ่านไฟล์จากแพ็กเกจไม่สำเร็จ', $errMsg, [4 => ['error', $errMsg]]);
                return ['status' => false, 'message' => $errMsg];
            }
            if (is_file($destPath)) {
                $oldHash = @hash_file('sha256', $destPath);
                $newHash = hash('sha256', $content);
                if ($oldHash !== false && hash_equals($oldHash, $newHash)) {
                    $unchangedCount++;
                } else {
                    $filesToUpdate[$relPath] = $zipIdx;
                }
            } else {
                $filesToAdd[$relPath] = $zipIdx;
            }

            $now = microtime(true);
            if ($scannedCount === $totalEntries || ($scannedCount % 25 === 0 && ($now - $lastScanReport) >= 0.14)) {
                $lastScanReport = $now;
                $scanPct    = 48 + (int)round(($scannedCount / $totalEntries) * 14);
                $scanDetail = "กำลังตรวจสอบความต่างไฟล์ {$scannedCount} / {$totalEntries} ไฟล์...";
                $tracker('running', $scanPct, 4, 'กำลังเปรียบเทียบไฟล์ที่เปลี่ยนแปลง (SHA-256)...', $scanDetail, [
                    4 => ['active', "{$scannedCount}/{$totalEntries} ไฟล์"],
                ]);
            }
        }

        $totalChanged = count($filesToUpdate) + count($filesToAdd);
        $diffSummary  = sprintf('แก้ไข %d / เพิ่ม %d ไฟล์ (ไม่เปลี่ยน %d)', count($filesToUpdate), count($filesToAdd), $unchangedCount);
        $tracker('running', 62, 5, 'กำลังสำรองไฟล์เดิมอัตโนมัติ (Rollback Snapshot)...', $diffSummary, [
            4 => ['done', $diffSummary],
            5 => ['active', $totalChanged > 0 ? "กำลังสำรอง {$totalChanged} ไฟล์..." : 'ไม่มีไฟล์เปลี่ยนแปลง'],
        ]);

        $current   = $this->getCurrentState();
        $fromSha   = $current['commit_sha'];
        $fromShort = $current['short_sha'] ?: 'initial';

        $prevSiteVersion = (string)($cfg['site_version'] ?? '');
        $newSiteVersion  = $this->buildVersionString($remoteShort, $ref, $cfg['branch']);
        $snapshotId      = '';
        $snapshotSize    = 0;

        if (!empty($filesToUpdate) || !empty($filesToAdd)) {
            $snapRes = $this->createSnapshot(
                array_keys($filesToUpdate),
                array_keys($filesToAdd),
                [
                    'from_sha'              => $fromSha,
                    'from_short'            => $fromShort,
                    'to_sha'                => $remoteSha,
                    'to_short'              => $remoteShort,
                    'to_message'            => $remoteMsg,
                    'target_ref'            => $ref,
                    'created_by'            => $updatedBy,
                    'previous_site_version' => $prevSiteVersion,
                    'new_site_version'      => $newSiteVersion,
                ],
                function (int $done, int $total, string $path) use ($tracker) {
                    $snapPct = 63 + (int)round(($done / max(1, $total)) * 10);
                    $tracker('running', $snapPct, 5, 'กำลังสำรองไฟล์เดิมอัตโนมัติ (Rollback Snapshot)...', "สำรองไฟล์ {$done} / {$total}: {$path}", [
                        5 => ['active', "{$done}/{$total} ไฟล์"],
                    ]);
                }
            );
            if (!$snapRes['ok']) {
                $zip->close();
                $errMsg = 'สร้างไฟล์สำรองก่อนอัปเดตไม่สำเร็จ: ' . $snapRes['error'];
                $tracker('error', 68, 5, 'สร้างไฟล์สำรองไม่สำเร็จ', $errMsg, [5 => ['error', $snapRes['error']]]);
                return ['status' => false, 'message' => $errMsg];
            }
            $snapshotId   = $snapRes['snapshot_id'];
            $snapshotSize = $snapRes['size'];
        }

        $snapDoneLabel = $snapshotId !== '' ? ('สำรองแล้ว (' . $this->formatBytes($snapshotSize) . ')') : 'ไม่มีไฟล์เปลี่ยนแปลง';
        $tracker('running', 74, 6, 'กำลังติดตั้งไฟล์อัปเดตลงเซิร์ฟเวอร์...', $totalChanged > 0 ? "เตรียมเขียนไฟล์ทั้งหมด {$totalChanged} ไฟล์" : 'ไฟล์ทั้งหมดตรงกับเวอร์ชันล่าสุดแล้ว', [
            5 => ['done', $snapDoneLabel],
            6 => ['active', $totalChanged > 0 ? "0/{$totalChanged} ไฟล์" : 'ไม่ต้องเขียนไฟล์เพิ่ม'],
        ], ['files_done' => 0, 'files_total' => $totalChanged]);

        $appliedFiles = [];
        $writeErrors  = [];
        $allToApply   = array_merge($filesToUpdate, $filesToAdd);
        $applyTotal   = count($allToApply);
        $applyIdx     = 0;
        $lastApplyRpt = 0.0;

        $this->enableMaintenanceMode("กำลังอัปเดตระบบเป็นเวอร์ชัน {$remoteShort}...");
        try {
            foreach ($allToApply as $relPath => $zipIdx) {
                $applyIdx++;
                $content = $zip->getFromIndex($zipIdx);
                if ($content === false) {
                    $writeErrors[] = $relPath . ': อ่านข้อมูลจาก ZIP ไม่สำเร็จ';
                    continue;
                }
                $err = $this->atomicWriteFile($this->baseDir . '/' . $relPath, $content);
                if ($err !== null) {
                    $writeErrors[] = $relPath . ': ' . $err;
                } else {
                    $appliedFiles[] = $relPath;
                }

                $now = microtime(true);
                if ($applyIdx === $applyTotal || $applyTotal <= 30 || ($now - $lastApplyRpt) >= 0.12) {
                    $lastApplyRpt = $now;
                    $applyPct = 74 + (int)round(($applyIdx / max(1, $applyTotal)) * 16);
                    $tracker('running', $applyPct, 6, 'กำลังติดตั้งไฟล์อัปเดตลงเซิร์ฟเวอร์...', "กำลังเขียนไฟล์ {$applyIdx} / {$applyTotal}: {$relPath}", [
                        6 => ['active', "{$applyIdx}/{$applyTotal} ไฟล์"],
                    ], ['files_done' => $applyIdx, 'files_total' => $applyTotal]);
                }
            }
        } finally {
            $this->disableMaintenanceMode();
            $zip->close();
        }

        $applyStepStatus = empty($writeErrors) ? 'done' : 'error';
        $applyStepDetail = empty($writeErrors)
            ? ($applyTotal > 0 ? "ติดตั้งแล้ว {$applyTotal} ไฟล์" : 'ตรงเวอร์ชันแล้ว')
            : ('ผิดพลาด ' . count($writeErrors) . ' ไฟล์');

        $tracker('running', 91, 7, 'กำลังล้างแคช PHP OPcache...', 'บังคับให้เซิร์ฟเวอร์โหลดโค้ดเวอร์ชันใหม่ทันที', [
            6 => [$applyStepStatus, $applyStepDetail],
            7 => ['active', 'กำลังล้าง OPcache...'],
        ]);
        $opcacheCleared = false;
        if (function_exists('opcache_reset')) {
            $opcacheCleared = @opcache_reset();
        }

        $schemaSummary = ['ran' => false, 'synced_indexes' => 0, 'errors' => []];
        if ($cfg['auto_migrate']) {
            $tracker('running', 94, 7, 'กำลังตรวจสอบและซิงค์ MongoDB Indexes...', 'ซิงค์ดัชนีฐานข้อมูลอัตโนมัติหลังอัปเดต', [
                7 => ['active', 'กำลังซิงค์ MongoDB Indexes...'],
            ]);
            $schemaSummary = $this->runPostUpdateMongoIndexSync();
        }

        $updatedAt = date('Y-m-d H:i:s');
        $tracker('running', 97, 7, 'กำลังอัปเดตเลขเวอร์ชันและบันทึกประวัติ...', "ซิงค์เลขเวอร์ชันเป็น v{$newSiteVersion}", [
            7 => ['active', "อัปเดตเลขเวอร์ชัน v{$newSiteVersion}..."],
        ]);
        $versionUpdated = false;
        if (empty($writeErrors)) {
            try {
                if ($newSiteVersion !== '') {
                    $versionUpdated = SystemSetting::updateSetting('site_version', $newSiteVersion);
                }
                SystemSetting::updateSetting('last_update_time', $updatedAt);
            } catch (Throwable $e) {
                error_log('SystemUpdater update site_version error: ' . $e->getMessage());
            }
        }

        $durationMs = (int)round((microtime(true) - $startedAt) * 1000);
        $newState = [
            'commit_sha'     => $remoteSha,
            'short_sha'      => $remoteShort,
            'site_version'   => $versionUpdated ? $newSiteVersion : $prevSiteVersion,
            'branch'         => $ref,
            'tag'            => ($ref !== $cfg['branch']) ? $ref : '',
            'commit_message' => $remoteMsg,
            'updated_at'     => $updatedAt,
            'updated_by'     => $updatedBy,
            'source'         => 'github_updater',
            'last_snapshot'  => $snapshotId,
        ];
        $this->writeJsonFile($this->stateFile, $newState);
        $this->clearCheckCache();

        $historyEntry = [
            'id'              => 'upd_' . date('Ymd_His') . '_' . bin2hex(random_bytes(2)),
            'type'            => 'update',
            'status'          => empty($writeErrors) ? 'success' : 'partial',
            'timestamp'       => date('Y-m-d H:i:s'),
            'actor'           => $updatedBy,
            'repo'            => $repo,
            'target_ref'      => $ref,
            'from_sha'        => $fromSha,
            'from_short'      => $fromShort,
            'to_sha'          => $remoteSha,
            'to_short'        => $remoteShort,
            'site_version'    => $newSiteVersion,
            'commit_message'  => $remoteMsg,
            'updated_count'   => count($filesToUpdate),
            'added_count'     => count($filesToAdd),
            'unchanged_count' => $unchangedCount,
            'protected_count' => count($skippedProt),
            'error_count'     => count($writeErrors),
            'snapshot_id'     => $snapshotId,
            'snapshot_size'   => $snapshotSize,
            'duration_ms'     => $durationMs,
        ];
        $this->appendHistory($historyEntry);
        $this->pruneOldSnapshots();

        if (empty($writeErrors)) {
            $tracker('done', 100, 7, 'อัปเดตระบบเสร็จสมบูรณ์แล้ว!', "เวอร์ชันใหม่ v{$newSiteVersion} (ใช้เวลา " . number_format($durationMs / 1000, 2) . ' วินาที)', [
                7 => ['done', "เวอร์ชัน v{$newSiteVersion} พร้อมใช้งาน"],
            ]);
        } else {
            $tracker('error', 100, 7, 'อัปเดตเสร็จบางส่วน (มีข้อผิดพลาดบางไฟล์)', 'เขียนไฟล์ไม่สำเร็จ ' . count($writeErrors) . ' ไฟล์', [
                7 => ['done', 'เสร็จสิ้น (มีข้อผิดพลาดบางไฟล์)'],
            ]);
        }

        return [
            'status'          => empty($writeErrors),
            'partial'         => !empty($writeErrors) && !empty($appliedFiles),
            'message'         => empty($writeErrors)
                ? sprintf(
                    'อัปเดตระบบเป็นเวอร์ชัน v%s สำเร็จแล้ว (อัปเดต %d ไฟล์, เพิ่มใหม่ %d ไฟล์, ข้ามไฟล์ป้องกัน %d ไฟล์)',
                    $newSiteVersion,
                    count($filesToUpdate),
                    count($filesToAdd),
                    count($skippedProt)
                )
                : 'อัปเดตเสร็จบางส่วน มีข้อผิดพลาดในการเขียน ' . count($writeErrors) . ' ไฟล์',
            'from_sha'        => $fromSha,
            'from_short'      => $fromShort,
            'to_sha'          => $remoteSha,
            'to_short'        => $remoteShort,
            'site_version'    => $newSiteVersion,
            'version_updated' => $versionUpdated,
            'commit_message'  => $remoteMsg,
            'updated_count'   => count($filesToUpdate),
            'added_count'     => count($filesToAdd),
            'unchanged_count' => $unchangedCount,
            'protected_count' => count($skippedProt),
            'applied_files'   => array_slice($appliedFiles, 0, 100),
            'write_errors'    => array_slice($writeErrors, 0, 30),
            'snapshot_id'     => $snapshotId,
            'opcache_cleared' => $opcacheCleared,
            'schema'          => $schemaSummary,
            'duration_ms'     => $durationMs,
            'current'         => $this->getCurrentState(),
        ];
    }

    /**
     * ย้อนกลับ (1-Click Rollback) ไปยัง Snapshot ที่สำรองไว้ก่อนหน้า
     */
    public function rollbackSnapshot(string $snapshotId, string $updatedBy = 'Admin', ?string $jobId = null): array
    {
        $startedAt = microtime(true);
        $safeJobId = $this->sanitizeJobId($jobId);
        $tracker   = $this->createProgressTracker($safeJobId, 'rollback', $this->getRollbackStepDefinitions());
        $this->cleanupOldProgressFiles();

        $tracker('running', 6, 1, 'กำลังตรวจสอบไฟล์สำรอง Snapshot...', "ตรวจสอบ {$snapshotId}", [
            1 => ['active', 'กำลังตรวจสอบไฟล์สำรอง...'],
        ]);

        $safeId = basename(trim($snapshotId));
        if (!preg_match('/^snapshot_[0-9A-Za-z_\-]+$/', $safeId)) {
            $tracker('error', 8, 1, 'รหัส Snapshot ไม่ถูกต้อง', 'รหัส Snapshot ไม่ถูกต้อง', [1 => ['error', 'รหัสไม่ถูกต้อง']]);
            return ['status' => false, 'message' => 'รหัส Snapshot ไม่ถูกต้อง'];
        }

        $zipPath = $this->backupDir . '/' . $safeId . '.zip';
        if (!is_file($zipPath)) {
            $errMsg = 'ไม่พบไฟล์สำรอง Snapshot นี้บนเซิร์ฟเวอร์';
            $tracker('error', 8, 1, 'ไม่พบไฟล์ Snapshot', $errMsg, [1 => ['error', $errMsg]]);
            return ['status' => false, 'message' => $errMsg];
        }

        if (!class_exists('ZipArchive')) {
            $errMsg = 'ไม่พบ PHP ZipArchive บนเซิร์ฟเวอร์';
            $tracker('error', 8, 1, 'ไม่พบ ZipArchive', $errMsg, [1 => ['error', $errMsg]]);
            return ['status' => false, 'message' => $errMsg];
        }

        $lockHandle = $this->acquireLock();
        if (!$lockHandle) {
            $errMsg = 'กำลังมีการอัปเดตหรือย้อนกลับระบบทำงานอยู่ กรุณารอสักครู่';
            $tracker('error', 10, 1, 'มีงานอื่นกำลังทำงานอยู่', $errMsg, [1 => ['error', 'ถูกล็อกชั่วคราว']]);
            return ['status' => false, 'message' => $errMsg];
        }

        $cfg = $this->getConfig(false);

        try {
            $tracker('running', 15, 2, 'กำลังเปิดไฟล์ Snapshot และอ่าน Manifest...', $safeId, [
                1 => ['done', 'พบไฟล์สำรองพร้อมกู้คืน'],
                2 => ['active', 'กำลังอ่านรายการไฟล์เดิม...'],
            ]);

            $zip = new ZipArchive();
            if ($zip->open($zipPath) !== true) {
                $errMsg = 'ไม่สามารถเปิดไฟล์ Snapshot ZIP ได้';
                $tracker('error', 18, 2, 'เปิดไฟล์ Snapshot ไม่สำเร็จ', $errMsg, [2 => ['error', $errMsg]]);
                return ['status' => false, 'message' => $errMsg];
            }

            $manifestRaw = $zip->getFromName('manifest.json');
            $manifest    = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
            if (!is_array($manifest)) {
                $zip->close();
                $errMsg = 'ไม่พบ manifest.json ในไฟล์ Snapshot';
                $tracker('error', 20, 2, 'ข้อมูล Manifest ไม่สมบูรณ์', $errMsg, [2 => ['error', $errMsg]]);
                return ['status' => false, 'message' => $errMsg];
            }

            $overwrittenList = array_values($manifest['overwritten_files'] ?? []);
            $addedList       = array_values($manifest['added_files'] ?? []);
            $totalRestore    = count($overwrittenList);
            $totalRemove     = count($addedList);

            $tracker('running', 25, 3, 'กำลังกู้คืนไฟล์เดิมกลับเข้าสู่ระบบ...', "เตรียมกู้คืน {$totalRestore} ไฟล์, ลบไฟล์ใหม่ {$totalRemove} ไฟล์", [
                2 => ['done', "กู้คืน {$totalRestore} / ลบ {$totalRemove} ไฟล์"],
                3 => ['active', "0/{$totalRestore} ไฟล์"],
            ]);

            $restored = 0;
            $removed  = 0;
            $errors   = [];

            $this->enableMaintenanceMode('กำลังย้อนกลับระบบไปยังเวอร์ชันก่อนหน้า...');
            try {
                $rIdx = 0;
                foreach ($overwrittenList as $relPath) {
                    $rIdx++;
                    $relPath = ltrim(str_replace('\\', '/', (string)$relPath), '/');
                    if (!$this->isSafeRelativePath($relPath) || $this->isProtectedPath($relPath, $cfg['exclude_paths'])) {
                        continue;
                    }
                    $content = $zip->getFromName('files/' . $relPath);
                    if ($content === false) {
                        $errors[] = "ไม่พบ {$relPath} ใน Snapshot";
                        continue;
                    }
                    $err = $this->atomicWriteFile($this->baseDir . '/' . $relPath, $content);
                    if ($err !== null) {
                        $errors[] = "{$relPath}: {$err}";
                    } else {
                        $restored++;
                    }
                    $rPct = 25 + (int)round(($rIdx / max(1, $totalRestore)) * 47);
                    $tracker('running', $rPct, 3, 'กำลังกู้คืนไฟล์เดิมกลับเข้าสู่ระบบ...', "กู้คืนไฟล์ {$rIdx} / {$totalRestore}: {$relPath}", [
                        3 => ['active', "{$rIdx}/{$totalRestore} ไฟล์"],
                    ]);
                }

                $tracker('running', 72, 4, 'กำลังลบไฟล์ที่ถูกเพิ่มใหม่ในรอบอัปเดตนั้น...', $totalRemove > 0 ? "เตรียมลบ {$totalRemove} ไฟล์" : 'ไม่มีไฟล์ที่ต้องลบ', [
                    3 => ['done', "กู้คืนแล้ว {$restored} ไฟล์"],
                    4 => ['active', $totalRemove > 0 ? "0/{$totalRemove} ไฟล์" : 'ไม่มีไฟล์ต้องลบ'],
                ]);

                $dIdx = 0;
                foreach ($addedList as $relPath) {
                    $dIdx++;
                    $relPath = ltrim(str_replace('\\', '/', (string)$relPath), '/');
                    if (!$this->isSafeRelativePath($relPath) || $this->isProtectedPath($relPath, $cfg['exclude_paths'])) {
                        continue;
                    }
                    $target = $this->baseDir . '/' . $relPath;
                    if (is_file($target)) {
                        if (@unlink($target)) {
                            $removed++;
                        } else {
                            $errors[] = "ไม่สามารถลบไฟล์ {$relPath}";
                        }
                    }
                    $dPct = 72 + (int)round(($dIdx / max(1, $totalRemove)) * 16);
                    $tracker('running', $dPct, 4, 'กำลังลบไฟล์ที่ถูกเพิ่มใหม่ในรอบอัปเดตนั้น...', "ลบไฟล์ {$dIdx} / {$totalRemove}: {$relPath}", [
                        4 => ['active', "{$dIdx}/{$totalRemove} ไฟล์"],
                    ]);
                }
            } finally {
                $this->disableMaintenanceMode();
                $zip->close();
            }

            $tracker('running', 90, 5, 'กำลังล้างแคชและคืนค่าเลขเวอร์ชันเดิม...', 'ล้าง OPcache และบันทึกประวัติการย้อนกลับ', [
                4 => ['done', "ลบแล้ว {$removed} ไฟล์"],
                5 => ['active', 'กำลังล้าง OPcache...'],
            ]);

            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }

            $fromSha      = (string)($manifest['from_sha'] ?? '');
            $fromShort    = (string)($manifest['from_short'] ?? ($fromSha !== '' ? substr($fromSha, 0, 7) : ''));
            $toShort      = (string)($manifest['to_short'] ?? '');
            $prevVer      = trim((string)($manifest['previous_site_version'] ?? ''));
            $rolledBackAt = date('Y-m-d H:i:s');

            if (empty($errors)) {
                $restoreVer = $prevVer !== '' ? $prevVer : $fromShort;
                try {
                    if ($restoreVer !== '' && $restoreVer !== 'initial') {
                        SystemSetting::updateSetting('site_version', $restoreVer);
                    }
                    SystemSetting::updateSetting('last_update_time', $rolledBackAt);
                } catch (Throwable $e) {
                    error_log('SystemUpdater rollback site_version error: ' . $e->getMessage());
                }
            }

            if ($fromSha !== '') {
                $this->writeJsonFile($this->stateFile, [
                    'commit_sha'     => $fromSha,
                    'short_sha'      => $fromShort,
                    'site_version'   => $prevVer !== '' ? $prevVer : $fromShort,
                    'branch'         => (string)($manifest['target_ref'] ?? self::DEFAULT_BRANCH),
                    'tag'            => '',
                    'commit_message' => "ย้อนกลับจาก {$toShort} (Snapshot: {$safeId})",
                    'updated_at'     => $rolledBackAt,
                    'updated_by'     => $updatedBy,
                    'source'         => 'rollback',
                ]);
            }
            $this->clearCheckCache();

            $durationMs = (int)round((microtime(true) - $startedAt) * 1000);
            $this->appendHistory([
                'id'             => 'rb_' . date('Ymd_His') . '_' . bin2hex(random_bytes(2)),
                'type'           => 'rollback',
                'status'         => empty($errors) ? 'success' : 'partial',
                'timestamp'      => date('Y-m-d H:i:s'),
                'actor'          => $updatedBy,
                'from_sha'       => (string)($manifest['to_sha'] ?? ''),
                'from_short'     => $toShort,
                'to_sha'         => $fromSha,
                'to_short'       => $fromShort,
                'commit_message' => "Rollback Snapshot {$safeId}",
                'updated_count'  => $restored,
                'added_count'    => 0,
                'removed_count'  => $removed,
                'error_count'    => count($errors),
                'snapshot_id'    => $safeId,
                'duration_ms'    => $durationMs,
            ]);

            $tracker(empty($errors) ? 'done' : 'error', 100, 5, empty($errors) ? 'ย้อนกลับระบบเสร็จสมบูรณ์!' : 'ย้อนกลับเสร็จบางส่วน', "กู้คืน {$restored} ไฟล์, ลบไฟล์ที่เพิ่มใหม่ {$removed} ไฟล์", [
                5 => ['done', 'เสร็จสมบูรณ์'],
            ]);

            return [
                'status'      => empty($errors),
                'message'     => empty($errors)
                    ? "ย้อนกลับระบบสำเร็จ (กู้คืน {$restored} ไฟล์, ลบไฟล์ที่เพิ่มใหม่ {$removed} ไฟล์)"
                    : 'ย้อนกลับระบบเสร็จบางส่วน มีข้อผิดพลาด ' . count($errors) . ' รายการ',
                'restored'    => $restored,
                'removed'     => $removed,
                'errors'      => array_slice($errors, 0, 20),
                'duration_ms' => $durationMs,
                'current'     => $this->getCurrentState(),
            ];
        } catch (Throwable $e) {
            $tracker('error', 0, 0, 'เกิดข้อผิดพลาดระหว่างย้อนกลับระบบ', $e->getMessage());
            throw $e;
        } finally {
            $this->releaseLock($lockHandle);
        }
    }

    /**
     * อ่านสถานะความคืบหน้าแบบเรียลไทม์ของงานอัปเดต/ย้อนกลับตาม job_id
     */
    public function getProgress(string $jobId): array
    {
        $safeJobId = $this->sanitizeJobId($jobId);
        if ($safeJobId === '') {
            return ['status' => false, 'message' => 'รหัสงานอัปเดตไม่ถูกต้อง'];
        }
        $file = $this->getProgressFilePath($safeJobId);
        if (!is_file($file)) {
            return [
                'status'   => true,
                'progress' => [
                    'job_id'      => $safeJobId,
                    'mode'        => 'update',
                    'state'       => 'starting',
                    'percent'     => 2,
                    'step_index'  => 1,
                    'total_steps' => 7,
                    'step_title'  => 'กำลังเริ่มต้นกระบวนการ...',
                    'detail'      => 'กำลังส่งคำสั่งไปยังเซิร์ฟเวอร์...',
                    'steps'       => $this->getUpdateStepDefinitions(),
                    'updated_at'  => time(),
                ],
            ];
        }
        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            return [
                'status'   => true,
                'progress' => [
                    'job_id'      => $safeJobId,
                    'mode'        => 'update',
                    'state'       => 'running',
                    'percent'     => 5,
                    'step_index'  => 1,
                    'total_steps' => 7,
                    'step_title'  => 'กำลังประมวลผล...',
                    'detail'      => '',
                    'steps'       => $this->getUpdateStepDefinitions(),
                    'updated_at'  => time(),
                ],
            ];
        }
        return ['status' => true, 'progress' => $decoded];
    }

    /**
     * ลบไฟล์ Snapshot เก่า
     */
    public function deleteSnapshot(string $snapshotId): array
    {
        $safeId = basename(trim($snapshotId));
        if (!preg_match('/^snapshot_[0-9A-Za-z_\-]+$/', $safeId)) {
            return ['status' => false, 'message' => 'รหัส Snapshot ไม่ถูกต้อง'];
        }
        $zipPath = $this->backupDir . '/' . $safeId . '.zip';
        if (!is_file($zipPath)) {
            return ['status' => false, 'message' => 'ไม่พบไฟล์ Snapshot นี้'];
        }
        if (!@unlink($zipPath)) {
            return ['status' => false, 'message' => 'ไม่สามารถลบไฟล์ Snapshot ได้'];
        }
        return ['status' => true, 'message' => 'ลบไฟล์สำรอง Snapshot เรียบร้อยแล้ว'];
    }

    /**
     * รายการ Snapshot ทั้งหมดที่พร้อมให้ย้อนกลับ (เรียงจากใหม่ไปเก่า)
     */
    public function listSnapshots(): array
    {
        if (!is_dir($this->backupDir)) {
            return [];
        }
        $files = glob($this->backupDir . '/snapshot_*.zip') ?: [];
        rsort($files);

        $list = [];
        foreach ($files as $path) {
            $id   = basename($path, '.zip');
            $size = (int)@filesize($path);
            $meta = [
                'snapshot_id'       => $id,
                'size_bytes'        => $size,
                'size_label'        => $this->formatBytes($size),
                'created_at'        => date('Y-m-d H:i:s', (int)@filemtime($path)),
                'created_by'        => '',
                'from_short'        => '',
                'to_short'          => '',
                'to_message'        => '',
                'overwritten_count' => 0,
                'added_count'       => 0,
            ];

            if (class_exists('ZipArchive')) {
                $zip = new ZipArchive();
                if ($zip->open($path) === true) {
                    $raw = $zip->getFromName('manifest.json');
                    $zip->close();
                    if (is_string($raw)) {
                        $m = json_decode($raw, true);
                        if (is_array($m)) {
                            $meta['created_at']        = (string)($m['created_at'] ?? $meta['created_at']);
                            $meta['created_by']        = (string)($m['created_by'] ?? '');
                            $meta['from_short']        = (string)($m['from_short'] ?? '');
                            $meta['to_short']          = (string)($m['to_short'] ?? '');
                            $meta['to_message']        = (string)($m['to_message'] ?? '');
                            $meta['overwritten_count'] = count($m['overwritten_files'] ?? []);
                            $meta['added_count']       = count($m['added_files'] ?? []);
                        }
                    }
                }
            }
            $list[] = $meta;
        }
        return $list;
    }

    /**
     * ประวัติการอัปเดต/ย้อนกลับล่าสุด
     */
    public function getUpdateHistory(): array
    {
        if (!is_file($this->historyFile)) {
            return [];
        }
        $decoded = json_decode((string)@file_get_contents($this->historyFile), true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * วิเคราะห์รายการ Commit และไฟล์ที่เปลี่ยนแปลง เพื่อสร้างสรุปภาษาไทยแยกตามโมดูลของ EduSync
     */
    public function buildThaiChangeSummary(array $commits, array $changedFiles): array
    {
        $typeMetaMap = [
            'feat'     => ['label' => 'ฟีเจอร์ใหม่',           'badge' => 'bg-emerald-50 text-emerald-700 border border-emerald-200', 'icon' => 'fa-sparkles'],
            'fix'      => ['label' => 'แก้ไขบั๊ก / ข้อผิดพลาด', 'badge' => 'bg-red-50 text-red-700 border border-red-200',            'icon' => 'fa-wrench'],
            'perf'     => ['label' => 'ปรับปรุงความเร็ว',       'badge' => 'bg-amber-50 text-amber-700 border border-amber-200',       'icon' => 'fa-bolt'],
            'ui'       => ['label' => 'ปรับปรุงหน้าตา UI',     'badge' => 'bg-sky-50 text-sky-700 border border-sky-200',            'icon' => 'fa-palette'],
            'style'    => ['label' => 'ปรับปรุงหน้าตา UI',     'badge' => 'bg-sky-50 text-sky-700 border border-sky-200',            'icon' => 'fa-palette'],
            'security' => ['label' => 'เพิ่มความปลอดภัย',       'badge' => 'bg-gray-900 text-white',                                   'icon' => 'fa-shield-halved'],
            'refactor' => ['label' => 'ปรับโครงสร้างโค้ด',      'badge' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',    'icon' => 'fa-code'],
            'docs'     => ['label' => 'เอกสารคู่มือ',           'badge' => 'bg-purple-50 text-purple-700 border border-purple-200',    'icon' => 'fa-book'],
            'chore'    => ['label' => 'ดูแลระบบทั่วไป',         'badge' => 'bg-gray-100 text-gray-700 border border-gray-200',         'icon' => 'fa-gear'],
        ];

        $moduleBuckets    = [];
        $totalActiveFiles = 0;
        $totalProtected   = 0;

        $statusThMap = [
            'added'    => 'เพิ่มไฟล์ใหม่',
            'modified' => 'แก้ไขไฟล์',
            'removed'  => 'ลบไฟล์',
            'renamed'  => 'เปลี่ยนชื่อไฟล์',
        ];

        foreach ($changedFiles as $f) {
            $path      = (string)($f['filename'] ?? '');
            $status    = (string)($f['status'] ?? 'modified');
            $protected = !empty($f['protected']);
            if ($path === '') continue;

            if ($protected) {
                $totalProtected++;
            } else {
                $totalActiveFiles++;
            }

            $modInfo = $this->detectThaiModuleFromPath($path);
            $modKey  = $modInfo['name'];
            if (!isset($moduleBuckets[$modKey])) {
                $moduleBuckets[$modKey] = [
                    'module'    => $modKey,
                    'icon'      => $modInfo['icon'],
                    'added'     => 0,
                    'modified'  => 0,
                    'removed'   => 0,
                    'protected' => 0,
                    'roles'     => [],
                    'files'     => [],
                ];
            }

            if ($protected) {
                $moduleBuckets[$modKey]['protected']++;
            } elseif ($status === 'added') {
                $moduleBuckets[$modKey]['added']++;
            } elseif ($status === 'removed') {
                $moduleBuckets[$modKey]['removed']++;
            } else {
                $moduleBuckets[$modKey]['modified']++;
            }

            $roleTh = $this->describeFileRoleThai($path);
            $moduleBuckets[$modKey]['roles'][$roleTh] = true;
            $moduleBuckets[$modKey]['files'][] = [
                'path'      => $path,
                'basename'  => basename($path),
                'status'    => $status,
                'status_th' => $statusThMap[$status] ?? 'แก้ไขไฟล์',
                'role_th'   => $roleTh,
                'additions' => (int)($f['additions'] ?? 0),
                'deletions' => (int)($f['deletions'] ?? 0),
                'protected' => $protected,
            ];
        }

        $modulesList = [];
        foreach ($moduleBuckets as $bucket) {
            $parts = [];
            if ($bucket['added'] > 0)     $parts[] = "เพิ่มใหม่ {$bucket['added']} ไฟล์";
            if ($bucket['modified'] > 0)  $parts[] = "ปรับปรุง {$bucket['modified']} ไฟล์";
            if ($bucket['removed'] > 0)   $parts[] = "ลบ {$bucket['removed']} ไฟล์";
            if ($bucket['protected'] > 0) $parts[] = "ข้ามไฟล์ป้องกัน {$bucket['protected']} ไฟล์";
            $bucket['summary_th'] = implode(' • ', $parts) ?: 'ไม่มีการเปลี่ยนแปลง';
            $bucket['roles']      = array_keys($bucket['roles']);
            $modulesList[]        = $bucket;
        }

        $commitItems = [];
        foreach ($commits as $c) {
            $fullMsg   = trim((string)($c['full_message'] ?? ($c['message'] ?? '')));
            $lines     = preg_split('/\r\n|\r|\n/', $fullMsg) ?: [];
            $subject   = trim((string)($lines[0] ?? ''));
            $bodyLines = array_slice($lines, 1);

            $typeKey      = 'chore';
            $scopes       = [];
            $cleanSubject = $subject;

            if (preg_match('/^([a-zA-Z]+)(?:\(([^)]+)\))?!?:\s*(.+)$/', $subject, $m)) {
                $rawType = strtolower(trim($m[1]));
                $typeKey = isset($typeMetaMap[$rawType]) ? $rawType : 'chore';
                if (!empty($m[2])) {
                    foreach (explode(',', $m[2]) as $sc) {
                        $sc = trim($sc);
                        if ($sc !== '') $scopes[] = $sc;
                    }
                }
                $cleanSubject = trim($m[3]);
            } elseif (preg_match('/(เพิ่ม|สร้าง|ใหม่|add)/iu', $subject)) {
                $typeKey = 'feat';
            } elseif (preg_match('/(แก้|บั๊?ก|ผิดพลาด|fix)/iu', $subject)) {
                $typeKey = 'fix';
            } elseif (preg_match('/(ปลอดภัย|security|csrf|xss|idor)/iu', $subject)) {
                $typeKey = 'security';
            } elseif (preg_match('/(readme|doc|เอกสาร)/iu', $subject)) {
                $typeKey = 'docs';
            } elseif (preg_match('/(เร็ว|หน่วง|ค้าง|ประสิทธิภาพ)/u', $subject)) {
                $typeKey = 'perf';
            } elseif (preg_match('/(หน้าตา|ออกแบบ|จัดหน้า|ปุ่ม|ui)/iu', $subject)) {
                $typeKey = 'ui';
            }

            $meta = $typeMetaMap[$typeKey] ?? $typeMetaMap['chore'];

            $thaiScopes = [];
            foreach ($scopes as $sc) {
                $thaiScopes[] = $this->translateScopeToThai($sc);
            }
            $thaiScopes = array_values(array_unique(array_filter($thaiScopes)));

            $bullets = [];
            foreach ($bodyLines as $bl) {
                $t = trim($bl);
                if ($t === '') continue;
                if (preg_match('/^(Signed-off-by|Co-authored-by|Change-Id):/i', $t)) continue;
                $t = preg_replace('/^[-*•]\s+/', '', $t);
                $bullets[] = $t;
            }

            $hasThaiInSubject = (bool)preg_match('/[\x{0E00}-\x{0E7F}]/u', $cleanSubject);
            $titleTh = $cleanSubject;
            if (!$hasThaiInSubject) {
                $scopePrefix = !empty($thaiScopes) ? implode(' / ', $thaiScopes) : 'ระบบ EduSync';
                $titleTh = $meta['label'] . ' — ' . $scopePrefix;
                if (empty($bullets)) {
                    $bullets[] = $cleanSubject;
                }
            }

            $commitItems[] = [
                'short_sha'   => (string)($c['short_sha'] ?? ''),
                'type_key'    => $typeKey,
                'type_th'     => $meta['label'],
                'badge_class' => $meta['badge'],
                'icon'        => $meta['icon'],
                'modules_th'  => $thaiScopes,
                'title_th'    => $titleTh,
                'raw_subject' => $subject,
                'bullets'     => $bullets,
                'author'      => (string)($c['author'] ?? ''),
                'date'        => (string)($c['date'] ?? ''),
            ];
        }

        $commitCount = count($commitItems);
        $modCount    = count($modulesList);
        $headline = sprintf(
            'รายการอัปเดตทั้งหมด %d รายการ%s',
            $commitCount,
            $modCount > 0 ? " • ครอบคลุม {$modCount} ส่วนของระบบ ({$totalActiveFiles} ไฟล์)" : ''
        );

        return [
            'headline'        => $headline,
            'commit_count'    => $commitCount,
            'module_count'    => $modCount,
            'active_files'    => $totalActiveFiles,
            'protected_files' => $totalProtected,
            'modules'         => $modulesList,
            'commit_items'    => $commitItems,
        ];
    }

    /**
     * ตรวจสอบว่าไฟล์นี้ถูกป้องกันไม่ให้เขียนทับ/ลบหรือไม่
     */
    public function isProtectedPath(string $relPath, array $customExcludes = []): bool
    {
        $norm = ltrim(str_replace('\\', '/', $relPath), '/');
        if ($norm === '') {
            return true;
        }
        $lower = strtolower($norm);

        if (preg_match('/^\.env(?!\.example$)/i', $norm)) {
            return true;
        }

        foreach (self::PROTECTED_EXACT as $exact) {
            if ($lower === strtolower($exact)) {
                return true;
            }
        }

        foreach (self::PROTECTED_PREFIXES as $prefix) {
            if (strpos($lower, strtolower($prefix)) === 0) {
                return true;
            }
        }

        foreach ($customExcludes as $rule) {
            $r = ltrim(str_replace('\\', '/', trim((string)$rule)), '/');
            if ($r === '') continue;
            $rLower = strtolower($r);
            if (substr($rLower, -1) === '/') {
                if (strpos($lower, $rLower) === 0) {
                    return true;
                }
            } elseif (strpos($rLower, '*') !== false) {
                if (fnmatch($rLower, $lower)) {
                    return true;
                }
            } else {
                if ($lower === $rLower || strpos($lower, $rLower . '/') === 0) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * ตรวจเช็ก Maintenance Flag สำหรับ index.php (auto-expire หลัง 120 วินาที ป้องกันเว็บค้างถาวร)
     */
    public static function getActiveMaintenanceInfo(string $baseDir): ?array
    {
        $flagPath = rtrim(str_replace('\\', '/', $baseDir), '/') . '/tmp/maintenance.flag';
        if (!is_file($flagPath)) {
            return null;
        }
        $mtime = @filemtime($flagPath);
        if ($mtime !== false && (time() - $mtime) > 120) {
            @unlink($flagPath);
            return null;
        }
        $raw  = (string)@file_get_contents($flagPath);
        $data = json_decode($raw, true);
        return is_array($data) ? $data : ['message' => 'ระบบกำลังอัปเดต กรุณารอสักครู่...'];
    }

    public function clearCheckCache(): void
    {
        if (is_file($this->checkCacheFile)) {
            @unlink($this->checkCacheFile);
        }
    }

    // ============================================================
    // Internal Helpers
    // ============================================================

    private function translateScopeToThai(string $scope): string
    {
        $s = strtolower(trim($scope));
        $map = [
            'updater'         => 'ระบบอัปเดตอัตโนมัติ (GitHub)',
            'update'          => 'ระบบอัปเดตอัตโนมัติ (GitHub)',
            'classroom_admin' => 'ระบบธุรการชั้นเรียน',
            'classroom-admin' => 'ระบบธุรการชั้นเรียน',
            'attendance'      => 'เช็คชื่อเข้าเรียน',
            'daily_record'    => 'บันทึกกิจกรรมรวมรายวัน',
            'milk'            => 'บันทึกการดื่มนม',
            'lunch'           => 'บันทึกอาหารกลางวัน',
            'toothbrush'      => 'บันทึกการแปรงฟัน',
            'growth'          => 'บันทึกน้ำหนัก-ส่วนสูง',
            'savings'         => 'บันทึกการออมเงิน',
            'report'          => 'ระบบรายงาน PDF',
            'pp5'             => 'ระบบ ปพ.5',
            'academic'        => 'ฝ่ายวิชาการ',
            'academic-year'   => 'จัดการปีการศึกษา',
            'student'         => 'จัดการนักเรียน',
            'classroom'       => 'จัดการชั้นเรียน',
            'subject'         => 'โครงสร้างรายวิชา',
            'club'            => 'กิจกรรมชุมนุม/ชมรม',
            'settings'        => 'ตั้งค่าระบบ',
            'auth'            => 'ระบบยืนยันตัวตน/สิทธิ์ผู้ใช้',
            'security'        => 'ความปลอดภัยระบบ',
        ];
        return $map[$s] ?? $scope;
    }

    private function detectThaiModuleFromPath(string $path): array
    {
        $p = strtolower(ltrim(str_replace('\\', '/', $path), '/'));
        $rules = [
            ['/(systemupdater|system_update|admin_update_notifier|_tab_system_update)/', 'ระบบอัปเดตอัตโนมัติ (GitHub)', 'fa-cloud-arrow-down'],
            ['/(classroomadmin|classroom_admin|classroomadmintermhelper)/', 'ระบบธุรการชั้นเรียน', 'fa-clipboard-list'],
            ['/(pp5|subjectscore|subject_score)/', 'ระบบ ปพ.5 และคะแนนรายวิชา', 'fa-file-shield'],
            ['/(academicyear|academic_year)/', 'จัดการปีการศึกษา', 'fa-calendar-alt'],
            ['/(student)/', 'จัดการนักเรียน', 'fa-user-graduate'],
            ['/(classroom)/', 'จัดการชั้นเรียน', 'fa-chalkboard-teacher'],
            ['/(subject|curriculumindicator|curriculum_indicator|standardcurriculum)/', 'โครงสร้างรายวิชาและตัวชี้วัด', 'fa-book-bookmark'],
            ['/(club)/', 'กิจกรรมชุมนุม/ชมรม', 'fa-users-rectangle'],
            ['/(characteristic|readinganalysis|reading_analysis)/', 'คุณลักษณะฯ / อ่าน คิดวิเคราะห์ เขียน', 'fa-award'],
            ['/(setting|customholiday|thaiholiday)/', 'ตั้งค่าระบบและวันหยุด', 'fa-cog'],
            ['/(admin|auth|user)/', 'บุคลากร / สิทธิ์ผู้ใช้งาน', 'fa-users-gear'],
            ['/(home|dashboard)/', 'หน้าหลักและแดชบอร์ด', 'fa-home'],
            ['/(views\/layouts\/)/', 'โครงสร้างหน้าเว็บหลัก (Sidebar / Footer)', 'fa-window-maximize'],
            ['/(^routes\/|^app\/core\/|^index\.php$|^\.htaccess$)/', 'แกนหลักระบบ / เส้นทาง / ความปลอดภัย', 'fa-microchip'],
            ['/(^readme\.md$)/', 'เอกสารคู่มือโปรเจกต์', 'fa-book'],
        ];
        foreach ($rules as [$regex, $name, $icon]) {
            if (preg_match($regex, $p)) {
                return ['name' => $name, 'icon' => $icon];
            }
        }
        return ['name' => 'ส่วนอื่นๆ ของระบบ', 'icon' => 'fa-folder-open'];
    }

    private function describeFileRoleThai(string $path): string
    {
        $p = strtolower(ltrim(str_replace('\\', '/', $path), '/'));
        if (strpos($p, 'app/controllers/') === 0) return 'ตัวควบคุม (Controller)';
        if (strpos($p, 'app/models/') === 0)      return 'โมเดลข้อมูล (Model)';
        if (strpos($p, 'app/helpers/') === 0)     return 'ตัวช่วยระบบ (Helper)';
        if (strpos($p, 'app/middleware/') === 0)  return 'มิดเดิลแวร์สิทธิ์ (Middleware)';
        if (strpos($p, 'views/') === 0)           return 'หน้าแสดงผล (View)';
        if (strpos($p, 'assets/js/') === 0)       return 'สคริปต์หน้าเว็บ (JavaScript)';
        if (strpos($p, 'assets/css/') === 0)      return 'สไตล์หน้าเว็บ (CSS)';
        if (strpos($p, 'routes/') === 0 || $p === 'index.php') return 'เส้นทางและจุดเริ่มระบบ';
        return 'ไฟล์ระบบ';
    }

    private function sanitizeJobId(?string $jobId): string
    {
        $id = trim((string)$jobId);
        if ($id === '' || !preg_match('/^[A-Za-z0-9_\-]{6,64}$/', $id)) {
            return '';
        }
        return $id;
    }

    private function getProgressFilePath(string $safeJobId): string
    {
        return $this->tmpDir . '/update_progress_' . $safeJobId . '.json';
    }

    private function cleanupOldProgressFiles(): void
    {
        if (!is_dir($this->tmpDir)) return;
        $now = time();
        foreach (glob($this->tmpDir . '/update_progress_*.json') ?: [] as $f) {
            $mt = @filemtime($f);
            if ($mt !== false && ($now - $mt) > 1800) {
                @unlink($f);
            }
        }
    }

    private function getUpdateStepDefinitions(): array
    {
        return [
            ['id' => 1, 'label' => 'ตรวจสอบความพร้อมของเซิร์ฟเวอร์', 'status' => 'pending', 'detail' => ''],
            ['id' => 2, 'label' => 'ตรวจสอบเวอร์ชันล่าสุดจาก GitHub', 'status' => 'pending', 'detail' => ''],
            ['id' => 3, 'label' => 'ดาวน์โหลดแพ็กเกจอัปเดตจาก GitHub', 'status' => 'pending', 'detail' => ''],
            ['id' => 4, 'label' => 'แตกไฟล์และเปรียบเทียบไฟล์ที่เปลี่ยน', 'status' => 'pending', 'detail' => ''],
            ['id' => 5, 'label' => 'สำรองไฟล์เดิมอัตโนมัติ (Rollback Snapshot)', 'status' => 'pending', 'detail' => ''],
            ['id' => 6, 'label' => 'ติดตั้งไฟล์อัปเดตลงเซิร์ฟเวอร์', 'status' => 'pending', 'detail' => ''],
            ['id' => 7, 'label' => 'ล้างแคช ซิงค์ฐานข้อมูล และอัปเดตเวอร์ชัน', 'status' => 'pending', 'detail' => ''],
        ];
    }

    private function getRollbackStepDefinitions(): array
    {
        return [
            ['id' => 1, 'label' => 'ตรวจสอบไฟล์สำรอง Snapshot', 'status' => 'pending', 'detail' => ''],
            ['id' => 2, 'label' => 'อ่านรายการไฟล์เดิมจาก Manifest', 'status' => 'pending', 'detail' => ''],
            ['id' => 3, 'label' => 'กู้คืนไฟล์เดิมกลับเข้าสู่ระบบ', 'status' => 'pending', 'detail' => ''],
            ['id' => 4, 'label' => 'ลบไฟล์ที่ถูกเพิ่มใหม่ในรอบนั้น', 'status' => 'pending', 'detail' => ''],
            ['id' => 5, 'label' => 'ล้างแคช คืนค่าเลขเวอร์ชัน และบันทึกประวัติ', 'status' => 'pending', 'detail' => ''],
        ];
    }

    private function createProgressTracker(string $safeJobId, string $mode, array $stepDefs): callable
    {
        $steps       = $stepDefs;
        $totalSteps  = count($steps);
        $lastPercent = 0;

        return function (string $state, int $percent, int $stepIndex, string $stepTitle, string $detail = '', array $stepUpdates = [], array $extra = []) use ($safeJobId, $mode, &$steps, $totalSteps, &$lastPercent) {
            if ($safeJobId === '') {
                return;
            }
            if ($percent > 0) {
                $lastPercent = max($lastPercent, min(100, $percent));
            }
            foreach ($stepUpdates as $id => $upd) {
                foreach ($steps as &$s) {
                    if ((int)$s['id'] === (int)$id) {
                        $s['status'] = (string)($upd[0] ?? $s['status']);
                        if (isset($upd[1])) {
                            $s['detail'] = (string)$upd[1];
                        }
                    }
                }
                unset($s);
            }

            $payload = array_merge([
                'job_id'      => $safeJobId,
                'mode'        => $mode,
                'state'       => $state,
                'percent'     => ($state === 'done') ? 100 : $lastPercent,
                'step_index'  => $stepIndex > 0 ? $stepIndex : 1,
                'total_steps' => $totalSteps,
                'step_title'  => $stepTitle,
                'detail'      => $detail,
                'steps'       => $steps,
                'updated_at'  => time(),
            ], $extra);

            $this->ensureRuntimeDirs();
            $path = $this->getProgressFilePath($safeJobId);
            $tmp  = $path . '.tmp.' . getmypid();
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json !== false && @file_put_contents($tmp, $json, LOCK_EX) !== false) {
                if (!@rename($tmp, $path)) {
                    @file_put_contents($path, $json, LOCK_EX);
                    @unlink($tmp);
                }
            }
        };
    }

    private function ensureRuntimeDirs(): void
    {
        foreach ([$this->tmpDir, $this->dataDir, $this->backupDir] as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
        }
        $ht = $this->backupDir . '/.htaccess';
        if (is_dir($this->backupDir) && !is_file($ht)) {
            @file_put_contents($ht, "Require all denied\nDeny from all\n");
        }
        $dataHt = $this->dataDir . '/.htaccess';
        if (is_dir($this->dataDir) && !is_file($dataHt)) {
            @file_put_contents($dataHt, "Require all denied\nDeny from all\n");
        }
    }

    private function createSnapshot(array $overwrittenFiles, array $addedFiles, array $meta, ?callable $onFileProgress = null): array
    {
        $this->ensureRuntimeDirs();
        $safeFrom = preg_replace('/[^a-zA-Z0-9]/', '', (string)($meta['from_short'] ?? 'init')) ?: 'init';
        $safeTo   = preg_replace('/[^a-zA-Z0-9]/', '', (string)($meta['to_short'] ?? 'new')) ?: 'new';
        $snapId   = 'snapshot_' . date('Ymd_His') . '_' . $safeFrom . '_to_' . $safeTo;
        $zipPath  = $this->backupDir . '/' . $snapId . '.zip';

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return ['ok' => false, 'error' => 'ไม่สามารถสร้างไฟล์ Snapshot ZIP ได้'];
        }

        $backedUp = [];
        $total    = count($overwrittenFiles);
        $idx      = 0;
        $lastRpt  = 0.0;
        foreach ($overwrittenFiles as $relPath) {
            $idx++;
            $full = $this->baseDir . '/' . $relPath;
            if (is_file($full) && is_readable($full)) {
                $zip->addFile($full, 'files/' . $relPath);
                $backedUp[] = $relPath;
            }
            if ($onFileProgress !== null) {
                $now = microtime(true);
                if ($idx === $total || $total <= 25 || ($now - $lastRpt) >= 0.14) {
                    $lastRpt = $now;
                    $onFileProgress($idx, $total, $relPath);
                }
            }
        }

        $manifest = [
            'snapshot_id'           => $snapId,
            'created_at'            => date('Y-m-d H:i:s'),
            'created_by'            => (string)($meta['created_by'] ?? 'Admin'),
            'from_sha'              => (string)($meta['from_sha'] ?? ''),
            'from_short'            => (string)($meta['from_short'] ?? ''),
            'to_sha'                => (string)($meta['to_sha'] ?? ''),
            'to_short'              => (string)($meta['to_short'] ?? ''),
            'to_message'            => (string)($meta['to_message'] ?? ''),
            'target_ref'            => (string)($meta['target_ref'] ?? ''),
            'previous_site_version' => (string)($meta['previous_site_version'] ?? ''),
            'new_site_version'      => (string)($meta['new_site_version'] ?? ''),
            'overwritten_files'     => $backedUp,
            'added_files'           => array_values($addedFiles),
        ];

        $zip->addFromString('manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $closed = $zip->close();
        if (!$closed || !is_file($zipPath)) {
            return ['ok' => false, 'error' => 'บันทึกไฟล์ Snapshot ZIP ไม่สมบูรณ์'];
        }

        return [
            'ok'          => true,
            'snapshot_id' => $snapId,
            'size'        => (int)@filesize($zipPath),
        ];
    }

    private function pruneOldSnapshots(): void
    {
        if (!is_dir($this->backupDir)) return;
        $files = glob($this->backupDir . '/snapshot_*.zip') ?: [];
        if (count($files) <= self::MAX_SNAPSHOTS) return;
        rsort($files);
        foreach (array_slice($files, self::MAX_SNAPSHOTS) as $old) {
            @unlink($old);
        }
    }

    private function atomicWriteFile(string $destPath, string $content): ?string
    {
        $dir = dirname($destPath);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return 'ไม่สามารถสร้างโฟลเดอร์ปลายทางได้';
        }
        $tmpPath = $destPath . '.upd_' . bin2hex(random_bytes(3)) . '.tmp';
        $written = @file_put_contents($tmpPath, $content, LOCK_EX);
        if ($written === false) {
            @unlink($tmpPath);
            return 'เขียนไฟล์ชั่วคราวไม่สำเร็จ (ตรวจสิทธิ์โฟลเดอร์)';
        }
        if (is_file($destPath)) {
            $perms = @fileperms($destPath);
            if ($perms !== false) {
                @chmod($tmpPath, $perms & 0777);
            }
        }
        if (!@rename($tmpPath, $destPath)) {
            if (!@copy($tmpPath, $destPath)) {
                @unlink($tmpPath);
                return 'แทนที่ไฟล์ปลายทางไม่สำเร็จ';
            }
            @unlink($tmpPath);
        }
        return null;
    }

    private function runPostUpdateMongoIndexSync(): array
    {
        $out = ['ran' => true, 'synced_indexes' => 0, 'errors' => []];
        try {
            $db = Database::getInstance()->getDB();

            $db->selectCollection('users')->createIndex(['username' => 1], ['unique' => true, 'name' => 'idx_username_unique']);
            $db->selectCollection('users')->createIndex(['role' => 1], ['name' => 'idx_role']);
            $db->selectCollection('classrooms')->createIndex(['teacher_id' => 1], ['name' => 'idx_teacher_id']);
            $db->selectCollection('classrooms')->createIndex(['teacher_id_2' => 1], ['name' => 'idx_teacher_id_2']);
            $db->selectCollection('academic_years')->createIndex(['is_current' => 1], ['name' => 'idx_is_current']);
            $db->selectCollection('academic_years')->createIndex(['year' => 1, 'semester' => 1], ['name' => 'idx_year_semester']);
            $out['synced_indexes'] += 6;

            $monthlyCollections = [
                'attendance'     => 'idx_attendance_lookup',
                'milk'           => 'idx_milk_lookup',
                'lunch'          => 'idx_lunch_lookup',
                'toothbrush'     => 'idx_toothbrush_lookup',
                'growth_records' => 'idx_growth_lookup',
                'savings'        => 'idx_savings_lookup',
            ];
            foreach ($monthlyCollections as $colName => $idxName) {
                $db->selectCollection($colName)->createIndex(
                    ['classroom_id' => 1, 'academic_year' => 1, 'semester' => 1, 'year_month' => 1],
                    ['name' => $idxName]
                );
                $out['synced_indexes']++;
            }
        } catch (Throwable $e) {
            $out['errors'][] = $e->getMessage();
        }
        return $out;
    }

    private function githubApiRequest(string $endpoint, string $token = ''): array
    {
        if (!extension_loaded('curl')) {
            return ['ok' => false, 'http_code' => 0, 'error' => 'เซิร์ฟเวอร์ไม่ได้เปิดใช้งาน PHP cURL'];
        }

        $url = 'https://api.github.com' . $endpoint;
        $headers = [
            'User-Agent: EduSync-Updater/1.0',
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $respHeaders = [];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_HEADERFUNCTION => static function ($curl, $line) use (&$respHeaders) {
                $len = strlen($line);
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $len;
            },
        ]);

        $body     = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ch       = null;

        if ($body === false) {
            return ['ok' => false, 'http_code' => 0, 'error' => 'เชื่อมต่อ GitHub ไม่สำเร็จ: ' . $curlErr];
        }

        $rateLimit = null;
        if (isset($respHeaders['x-ratelimit-remaining'])) {
            $rateLimit = [
                'remaining' => (int)$respHeaders['x-ratelimit-remaining'],
                'limit'     => (int)($respHeaders['x-ratelimit-limit'] ?? 60),
            ];
        }

        $decoded = json_decode((string)$body, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            return ['ok' => true, 'http_code' => $httpCode, 'data' => $decoded, 'rate_limit' => $rateLimit];
        }

        $ghMsg = is_array($decoded) ? (string)($decoded['message'] ?? '') : '';
        if ($httpCode === 401) {
            $msg = 'GitHub Token ไม่ถูกต้องหรือหมดอายุ กรุณาตรวจสอบหรือสร้าง Token ใหม่';
        } elseif ($httpCode === 404) {
            $msg = ($token === '')
                ? 'ไม่พบ Repository หรือ Repo นี้เป็น Private — กรุณาใส่ GitHub Token (สิทธิ์ Contents: Read-only) ในหน้าตั้งค่า GitHub'
                : 'ไม่พบ Repository หรือ Branch/Tag ที่ระบุ (หรือ Token ไม่มีสิทธิ์เข้าถึง Repo นี้)';
        } elseif ($httpCode === 403 && stripos($ghMsg, 'rate limit') !== false) {
            $msg = 'เกินโควตา GitHub API ชั่วคราว — แนะนำให้ใส่ GitHub Token เพื่อเพิ่มโควตาเป็น 5,000 ครั้ง/ชั่วโมง';
        } else {
            $msg = "GitHub API ตอบกลับ HTTP {$httpCode}" . ($ghMsg !== '' ? " ({$ghMsg})" : '');
        }

        return ['ok' => false, 'http_code' => $httpCode, 'error' => $msg, 'rate_limit' => $rateLimit];
    }

    private function downloadFile(string $url, string $destPath, string $token = '', ?callable $onProgress = null): array
    {
        $this->ensureRuntimeDirs();
        $fp = @fopen($destPath, 'wb');
        if (!$fp) {
            return ['ok' => false, 'error' => 'ไม่สามารถสร้างไฟล์ดาวน์โหลดชั่วคราวใน tmp/ ได้'];
        }

        $headers = [
            'User-Agent: EduSync-Updater/1.0',
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $curlOpts = [
            CURLOPT_FILE           => $fp,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_TIMEOUT        => 180,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ];
        if ($onProgress !== null) {
            $curlOpts[CURLOPT_NOPROGRESS] = false;
            $curlOpts[CURLOPT_PROGRESSFUNCTION] = static function ($ch, $dlTotal, $dlNow, $ulTotal, $ulNow) use ($onProgress) {
                if ((int)$dlNow > 0 || (int)$dlTotal > 0) {
                    $onProgress((int)$dlNow, (int)$dlTotal);
                }
                return 0;
            };
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, $curlOpts);

        $ok       = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ch       = null;
        fclose($fp);

        if (!$ok) {
            @unlink($destPath);
            return ['ok' => false, 'error' => $curlErr ?: 'cURL download failed'];
        }
        if ($httpCode < 200 || $httpCode >= 300 || !is_file($destPath) || filesize($destPath) < 512) {
            @unlink($destPath);
            return ['ok' => false, 'error' => "HTTP {$httpCode} (ตรวจสอบ GitHub Token หรือสิทธิ์เข้าถึง Repo)"];
        }
        return ['ok' => true, 'size' => filesize($destPath)];
    }

    private function detectZipRootPrefix(ZipArchive $zip): ?string
    {
        if ($zip->numFiles === 0) return null;
        $first    = str_replace('\\', '/', (string)$zip->getNameIndex(0));
        $slashPos = strpos($first, '/');
        if ($slashPos === false) {
            return '';
        }
        $candidate = substr($first, 0, $slashPos + 1);
        for ($i = 0; $i < min($zip->numFiles, 25); $i++) {
            $n = str_replace('\\', '/', (string)$zip->getNameIndex($i));
            if (strpos($n, $candidate) !== 0) {
                return '';
            }
        }
        return $candidate;
    }

    private function isSafeRelativePath(string $relPath): bool
    {
        if ($relPath === '' || strpos($relPath, "\0") !== false) return false;
        if ($relPath[0] === '/' || $relPath[0] === '\\') return false;
        if (preg_match('/^[A-Za-z]:/', $relPath)) return false;
        $parts = explode('/', str_replace('\\', '/', $relPath));
        foreach ($parts as $p) {
            if ($p === '..' || $p === '.') return false;
        }
        return true;
    }

    private function readLocalGitHead(): array
    {
        $gitDir   = $this->baseDir . '/.git';
        $headFile = $gitDir . '/HEAD';
        if (!is_file($headFile)) {
            return ['sha' => '', 'branch' => ''];
        }
        $head = trim((string)@file_get_contents($headFile));
        if (preg_match('/^[0-9a-f]{40}$/i', $head)) {
            return ['sha' => strtolower($head), 'branch' => 'detached'];
        }
        if (strpos($head, 'ref:') === 0) {
            $ref     = trim(substr($head, 4));
            $branch  = preg_replace('#^refs/heads/#', '', $ref);
            $refFile = $gitDir . '/' . $ref;
            if (is_file($refFile)) {
                $sha = trim((string)@file_get_contents($refFile));
                if (preg_match('/^[0-9a-f]{40}$/i', $sha)) {
                    return ['sha' => strtolower($sha), 'branch' => $branch];
                }
            }
            $packed = $gitDir . '/packed-refs';
            if (is_file($packed)) {
                foreach (file($packed, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    if ($line === '' || $line[0] === '#' || $line[0] === '^') continue;
                    $cols = preg_split('/\s+/', trim($line));
                    if (count($cols) >= 2 && $cols[1] === $ref && preg_match('/^[0-9a-f]{40}$/i', $cols[0])) {
                        return ['sha' => strtolower($cols[0]), 'branch' => $branch];
                    }
                }
            }
            return ['sha' => '', 'branch' => $branch];
        }
        return ['sha' => '', 'branch' => ''];
    }

    private function acquireLock()
    {
        $this->ensureRuntimeDirs();
        $fp = @fopen($this->lockFile, 'c+');
        if (!$fp) return false;
        if (!@flock($fp, LOCK_EX | LOCK_NB)) {
            fclose($fp);
            return false;
        }
        ftruncate($fp, 0);
        fwrite($fp, json_encode(['pid' => getmypid(), 'time' => date('Y-m-d H:i:s')]));
        fflush($fp);
        return $fp;
    }

    private function releaseLock($fp): void
    {
        if (is_resource($fp)) {
            @flock($fp, LOCK_UN);
            @fclose($fp);
        }
        if (is_file($this->lockFile)) {
            @unlink($this->lockFile);
        }
    }

    private function isUpdateLocked(): bool
    {
        if (!is_file($this->lockFile)) return false;
        $fp = @fopen($this->lockFile, 'r+');
        if (!$fp) return false;
        $canLock = @flock($fp, LOCK_EX | LOCK_NB);
        if ($canLock) {
            @flock($fp, LOCK_UN);
            fclose($fp);
            return false;
        }
        fclose($fp);
        return true;
    }

    private function enableMaintenanceMode(string $message): void
    {
        $this->ensureRuntimeDirs();
        @file_put_contents($this->maintenanceFile, json_encode([
            'started_at' => date('Y-m-d H:i:s'),
            'message'    => $message,
        ], JSON_UNESCAPED_UNICODE));
    }

    private function disableMaintenanceMode(): void
    {
        if (is_file($this->maintenanceFile)) {
            @unlink($this->maintenanceFile);
        }
    }

    private function appendHistory(array $entry): void
    {
        $this->ensureRuntimeDirs();
        $list = $this->getUpdateHistory();
        array_unshift($list, $entry);
        $list = array_slice($list, 0, self::MAX_HISTORY);
        $this->writeJsonFile($this->historyFile, $list);
    }

    private function saveCheckCache(string $cacheKey, array $payload): void
    {
        $data               = $payload;
        $data['_cache_key'] = $cacheKey;
        $data['_cached_at'] = time();
        $this->writeJsonFile($this->checkCacheFile, $data);
    }

    private function writeJsonFile(string $path, array $data): void
    {
        $this->ensureRuntimeDirs();
        @file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }

    private function parseExcludeLines(string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $clean = [];
        foreach ($lines as $line) {
            $t = ltrim(str_replace('\\', '/', trim($line)), '/');
            if ($t === '' || $t[0] === '#') continue;
            if (strpos($t, '..') !== false || strpos($t, "\0") !== false) continue;
            $clean[$t] = $t;
        }
        return array_values($clean);
    }

    private function getEncryptionKey(): string
    {
        $seed = (string)(getenv('APP_SECRET') ?: getenv('MONGODB_URI') ?: getenv('MONGODB_DB') ?: $this->baseDir);
        return hash('sha256', 'edusync_updater_v1|' . $seed . '|' . $this->baseDir, true);
    }

    public function encryptSecret(string $plain): string
    {
        if ($plain === '') return '';
        if (function_exists('openssl_encrypt')) {
            $iv  = random_bytes(12);
            $tag = '';
            $ct  = @openssl_encrypt($plain, 'aes-256-gcm', $this->getEncryptionKey(), OPENSSL_RAW_DATA, $iv, $tag);
            if ($ct !== false && $tag !== '') {
                return 'enc:v1:' . base64_encode($iv . $tag . $ct);
            }
        }
        return 'b64:v1:' . base64_encode($plain);
    }

    public function decryptSecret(string $stored): string
    {
        if ($stored === '') return '';
        if (strpos($stored, 'enc:v1:') === 0 && function_exists('openssl_decrypt')) {
            $raw = base64_decode(substr($stored, 7), true);
            if ($raw !== false && strlen($raw) > 28) {
                $iv  = substr($raw, 0, 12);
                $tag = substr($raw, 12, 16);
                $ct  = substr($raw, 28);
                $pt  = @openssl_decrypt($ct, 'aes-256-gcm', $this->getEncryptionKey(), OPENSSL_RAW_DATA, $iv, $tag);
                if ($pt !== false) {
                    return $pt;
                }
            }
            return '';
        }
        if (strpos($stored, 'b64:v1:') === 0) {
            $pt = base64_decode(substr($stored, 7), true);
            return $pt !== false ? $pt : '';
        }
        return $stored;
    }

    private function maskToken(string $token): string
    {
        if ($token === '') return '';
        $len = strlen($token);
        if ($len <= 8) return str_repeat('•', $len);
        return substr($token, 0, 4) . str_repeat('•', min(12, $len - 8)) . substr($token, -4);
    }

    private function formatBangkokDate(string $iso): string
    {
        if ($iso === '') return '';
        $ts = strtotime($iso);
        if ($ts === false) return $iso;
        return date('d/m/Y H:i', $ts);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) return $bytes . ' B';
        if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
        return round($bytes / 1048576, 2) . ' MB';
    }
}
