<?php
/**
 * ============================================
 * EduSync - Settings Tab: ระบบตรวจสอบและอัปเดตระบบจาก GitHub (Admin Only)
 * แยก 2 หน้าย่อยชัดเจน:
 *   1) หน้าตรวจสอบ & อัปเดตระบบ (sub=check)
 *   2) หน้าตั้งค่า GitHub & ความพร้อมเซิร์ฟเวอร์ (sub=github)
 * ============================================
 */
$updData        = $systemUpdateData ?? [];
$updCfg         = $updData['config'] ?? [];
$updCur         = $updData['current'] ?? [];
$updEnv         = $updData['environment'] ?? ['ready' => false, 'checks' => []];
$updSnapshots   = $updData['snapshots'] ?? [];
$updHistory     = $updData['history'] ?? [];
$updProtected   = $updData['protected'] ?? [];
$updReady       = !empty($updEnv['ready']);
$updHasToken    = !empty($updCfg['has_token']);
$updTokenSource = (string)($updCfg['token_source'] ?? 'none');
$updTokenMasked = (string)($updCfg['token_masked'] ?? '');
$updSub         = (($_GET['sub'] ?? '') === 'github') ? 'github' : 'check';
?>

<!-- Tab 5: อัปเดตระบบ (GitHub 1-Click System Updater) -->
<div id="tabs-with-underline-5" class="hidden animate-fade-in" role="tabpanel" aria-labelledby="tabs-with-underline-item-5">
    <!-- Sub-View Switcher Bar -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-6">
        <div class="inline-flex items-center bg-gray-100/90 p-1 rounded-2xl border border-gray-200/70 shadow-inner w-fit" role="tablist">
            <button type="button"
                    id="btnUpdViewCheck"
                    onclick="switchSystemUpdateView('check')"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all <?= $updSub === 'check' ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900' ?>">
                <i class="fas fa-cloud-arrow-down"></i>
                <span>ตรวจสอบ &amp; อัปเดตระบบ</span>
            </button>
            <button type="button"
                    id="btnUpdViewGithub"
                    onclick="switchSystemUpdateView('github')"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all <?= $updSub === 'github' ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900' ?>">
                <i class="fab fa-github"></i>
                <span>ตั้งค่า GitHub</span>
                <span id="updSubTabTokenDot" class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $updHasToken ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>">
                    <?= $updHasToken ? 'เชื่อมต่อแล้ว' : 'ยังไม่ใส่ Token' ?>
                </span>
            </button>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <span id="updEnvBadge" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold border <?= $updReady ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200' ?>">
                <i class="fas <?= $updReady ? 'fa-circle-check' : 'fa-triangle-exclamation' ?>"></i>
                <?= $updReady ? 'เซิร์ฟเวอร์พร้อมอัปเดต' : 'ตรวจพบปัญหาความพร้อม' ?>
            </span>
        </div>
    </div>

    <!-- ================================================================== -->
    <!-- หน้า 1: ตรวจสอบ & อัปเดตระบบ (Update Center + Rollback)             -->
    <!-- ================================================================== -->
    <div id="updViewCheck" class="space-y-6 <?= $updSub === 'check' ? '' : 'hidden' ?>">

        <!-- 1.1 Version Comparison & Action Card -->
        <div class="bg-gray-50/50 rounded-2xl border border-gray-200/80 p-5 sm:p-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-4 mb-5 border-b border-gray-200/80">
                <div>
                    <h2 class="text-lg font-black text-gray-900 flex items-center gap-2">
                        <i class="fas fa-cloud-arrow-down text-indigo-600"></i>
                        ตรวจสอบและอัปเดตระบบ (System Update Center)
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">
                        เปรียบเทียบเวอร์ชันปัจจุบันกับโค้ดล่าสุดบน <code id="updHeaderRepoLabel" class="px-1.5 py-0.5 bg-indigo-50 text-indigo-700 rounded font-mono text-xs font-bold"><?= htmlspecialchars($updCfg['repo'] ?? 'AnuchitZaza303/edusync') ?></code> พร้อมสำรองไฟล์เดิมและอัปเดตเลขเวอร์ชันอัตโนมัติ
                    </p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <button type="button" onclick="switchSystemUpdateView('github')" class="px-3.5 py-2 rounded-xl border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 text-xs sm:text-sm font-bold transition-colors inline-flex items-center gap-1.5 shadow-sm">
                        <i class="fas fa-gear text-gray-400"></i> ตั้งค่า GitHub
                    </button>
                    <button type="button" id="btnCheckUpdate" onclick="checkSystemUpdates()" class="px-4 py-2 rounded-xl bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-indigo-500/20 transition-all inline-flex items-center gap-2">
                        <i class="fas fa-rotate"></i> ตรวจสอบอัปเดตจาก GitHub
                    </button>
                </div>
            </div>

            <!-- Version Comparison Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
                <!-- Current Server Version -->
                <div class="bg-white rounded-2xl border border-gray-200 p-4 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-black text-gray-500 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fas fa-server text-indigo-500"></i> เวอร์ชันปัจจุบันบนเซิร์ฟเวอร์
                            </span>
                            <span id="updCurBranch" class="px-2 py-0.5 rounded-lg bg-gray-100 border border-gray-200 text-gray-700 font-mono text-xs font-bold">
                                <?= htmlspecialchars($updCur['branch'] ?: ($updCfg['branch'] ?? 'main')) ?>
                            </span>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <span id="updCurSha" class="text-xl font-black font-mono text-gray-900">
                                <?= !empty($updCur['short_sha']) ? htmlspecialchars($updCur['short_sha']) : 'ยังไม่เคยอัปเดตผ่านระบบ' ?>
                            </span>
                            <?php if (!empty($updCfg['site_version'])): ?>
                                <?php $dispSiteVer = (stripos($updCfg['site_version'], 'v') === 0) ? $updCfg['site_version'] : ('v' . $updCfg['site_version']); ?>
                                <span id="updCurVersionPill" class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-100 font-mono text-xs font-bold">
                                    <?= htmlspecialchars($dispSiteVer) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div id="updCurMsg" class="text-xs text-gray-500 truncate" title="<?= htmlspecialchars($updCur['commit_message'] ?? '') ?>">
                            <?= !empty($updCur['commit_message']) ? htmlspecialchars($updCur['commit_message']) : 'กด "ตรวจสอบอัปเดตจาก GitHub" เพื่อเทียบกับโค้ดล่าสุด' ?>
                        </div>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between flex-wrap gap-2 text-[11px] text-gray-500">
                        <span><i class="far fa-clock mr-1"></i>อัปเดตล่าสุด: <strong id="updCurUpdatedAt" class="text-gray-700"><?= !empty($updCur['updated_at']) ? htmlspecialchars($updCur['updated_at']) : '-' ?></strong></span>
                        <span><i class="far fa-user mr-1"></i>โดย: <strong id="updCurUpdatedBy" class="text-gray-700"><?= !empty($updCur['updated_by']) ? htmlspecialchars($updCur['updated_by']) : '-' ?></strong></span>
                    </div>
                </div>

                <!-- Remote GitHub Version -->
                <div id="updRemoteCard" class="rounded-2xl border border-indigo-200/80 p-4 flex flex-col justify-between bg-gradient-to-br from-slate-50 to-indigo-50/70">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-black text-gray-600 uppercase tracking-wide flex items-center gap-1.5">
                                <i class="fab fa-github text-gray-900"></i> เวอร์ชันล่าสุดบน GitHub
                            </span>
                            <select id="updTargetRefSelect" onchange="onUpdTargetRefChange()" class="bg-white border border-gray-200 rounded-lg px-2.5 py-1 text-xs font-mono font-bold text-gray-700 outline-none focus:border-indigo-500 cursor-pointer max-w-[200px]">
                                <option value="<?= htmlspecialchars($updCfg['branch'] ?? 'main') ?>">branch: <?= htmlspecialchars($updCfg['branch'] ?? 'main') ?></option>
                            </select>
                        </div>

                        <div id="updRemoteIdle" class="py-2 flex items-start gap-3 text-gray-600">
                            <div class="w-9 h-9 rounded-xl bg-white border border-indigo-100 text-indigo-600 flex items-center justify-center flex-shrink-0 shadow-sm">
                                <i class="fas fa-cloud"></i>
                            </div>
                            <div class="text-xs leading-relaxed">
                                กดปุ่ม <strong>"ตรวจสอบอัปเดตจาก GitHub"</strong> เพื่อดูเวอร์ชันล่าสุดและรายการไฟล์ที่เปลี่ยนแปลง
                                <?php if (!$updHasToken): ?>
                                    <div class="text-amber-700 mt-1">
                                        <i class="fas fa-key mr-1"></i>หาก Repo เป็น <strong>Private</strong> กรุณาไปที่หน้า
                                        <button type="button" onclick="switchSystemUpdateView('github')" class="underline font-bold text-indigo-700 hover:text-indigo-900">ตั้งค่า GitHub</button>
                                        เพื่อใส่ Token ก่อน
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div id="updRemoteResult" class="hidden">
                            <div class="flex items-center justify-between gap-2 flex-wrap mb-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span id="updRemoteSha" class="text-xl font-black font-mono text-indigo-700">-</span>
                                    <span id="updStatusPill" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold">-</span>
                                </div>
                                <button type="button" id="btnApplyUpdate" onclick="confirmApplySystemUpdate()" class="hidden px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-all inline-flex items-center gap-1.5">
                                    <i class="fas fa-rocket"></i> อัปเดตระบบตอนนี้
                                </button>
                            </div>
                            <div id="updRemoteMsg" class="text-xs font-semibold text-gray-800 truncate">-</div>
                        </div>

                        <div id="updRemoteError" class="hidden mt-2 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-medium"></div>
                    </div>

                    <div id="updRemoteMeta" class="hidden mt-3 pt-2.5 border-t border-indigo-100 flex items-center justify-between flex-wrap gap-2 text-[11px] text-gray-500">
                        <span><i class="far fa-calendar mr-1"></i>วันที่ Commit: <strong id="updRemoteDate" class="text-gray-700">-</strong></span>
                        <span><i class="far fa-id-badge mr-1"></i>โดย: <strong id="updRemoteAuthor" class="text-gray-700">-</strong></span>
                    </div>
                </div>
            </div>

            <!-- Changelog & Changed Files Preview -->
            <div id="updPreviewPanel" class="hidden bg-white rounded-2xl border border-gray-200 p-4 mt-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 mb-3 border-b border-gray-100">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs sm:text-sm font-black text-gray-900 flex items-center gap-1.5">
                            <i class="fas fa-list-check text-indigo-600"></i> รายละเอียดการอัปเดต
                        </span>
                        <span id="updCommitCountBadge" class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold">0 commits</span>
                        <span id="updFileCountBadge" class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[11px] font-bold">0 ไฟล์</span>
                        <span id="updProtectedCountBadge" class="hidden px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">ข้าม 0 ไฟล์ป้องกัน</span>
                    </div>
                    <div class="inline-flex items-center bg-gray-100 p-0.5 rounded-xl border border-gray-200 w-fit">
                        <button type="button" id="btnShowSummary" onclick="switchUpdPreviewTab('summary')" class="px-3 py-1 rounded-lg text-xs font-bold bg-indigo-600 text-white transition-all">
                            <i class="fas fa-clipboard-list mr-1"></i>สรุปภาษาไทย
                        </button>
                        <button type="button" id="btnShowCommits" onclick="switchUpdPreviewTab('commits')" class="px-3 py-1 rounded-lg text-xs font-bold text-gray-600 hover:text-gray-900 transition-all">
                            <i class="fas fa-code-commit mr-1"></i>รายการ Commit
                        </button>
                        <button type="button" id="btnShowFiles" onclick="switchUpdPreviewTab('files')" class="px-3 py-1 rounded-lg text-xs font-bold text-gray-600 hover:text-gray-900 transition-all">
                            <i class="fas fa-file-code mr-1"></i>ไฟล์ที่เปลี่ยน
                        </button>
                    </div>
                </div>

                <div id="updPreviewSummary" class="max-h-96 overflow-y-auto pr-1"></div>
                <div id="updPreviewCommits" class="hidden max-h-72 overflow-y-auto pr-1"></div>
                <div id="updPreviewFiles" class="hidden max-h-72 overflow-y-auto pr-1"></div>
            </div>
        </div>

        <!-- 1.2 Rollback Snapshots & Update History Card -->
        <div class="bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3.5 mb-4 border-b border-gray-100">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                        <i class="fas fa-clock-rotate-left text-emerald-600"></i>
                        จุดสำรองย้อนกลับ (Rollback) &amp; ประวัติการอัปเดต
                    </h3>
                    <span id="updSnapshotCountBadge" class="px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-700 text-xs font-bold"><?= count($updSnapshots) ?> Snapshots</span>
                </div>
                <div class="inline-flex items-center bg-gray-100 p-1 rounded-xl border border-gray-200 w-fit">
                    <button type="button" id="subtab-snapshots-btn" onclick="switchUpdHistoryTab('snapshots')" class="px-3 py-1 rounded-lg text-xs font-bold bg-indigo-600 text-white transition-all">
                        <i class="fas fa-rotate-left mr-1"></i>จุดย้อนกลับ (Snapshots)
                    </button>
                    <button type="button" id="subtab-history-btn" onclick="switchUpdHistoryTab('history')" class="px-3 py-1 rounded-lg text-xs font-bold text-gray-600 hover:text-gray-900 transition-all">
                        <i class="fas fa-book mr-1"></i>ประวัติการอัปเดต
                    </button>
                </div>
            </div>

            <div id="subtab-snapshots">
                <div id="updSnapshotsList" class="max-h-96 overflow-y-auto pr-1"></div>
            </div>
            <div id="subtab-history" class="hidden">
                <div id="updHistoryList" class="max-h-96 overflow-y-auto pr-1"></div>
            </div>
        </div>
    </div>

    <!-- ================================================================== -->
    <!-- หน้า 2: ตั้งค่า GitHub, การป้องกันไฟล์ และความพร้อมเซิร์ฟเวอร์       -->
    <!-- ================================================================== -->
    <div id="updViewGithub" class="<?= $updSub === 'github' ? '' : 'hidden' ?>">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left: GitHub Config Form -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-gray-200 p-5 sm:p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-4 border-b border-gray-100">
                    <div>
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fab fa-github"></i> ตั้งค่าการเชื่อมต่อ GitHub &amp; การป้องกันไฟล์
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">กำหนด Repository, Branch, Token สำหรับ Private Repo และรายชื่อไฟล์ที่ยกเว้นไม่ให้เขียนทับ</p>
                    </div>
                    <button type="button" onclick="openGithubTokenGuide()" class="px-3 py-1.5 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-bold inline-flex items-center gap-1.5 transition-colors">
                        <i class="fas fa-circle-question text-indigo-500"></i> คู่มือสร้าง Token
                    </button>
                </div>

                <div class="mb-4 flex items-center justify-between flex-wrap gap-2 p-3 rounded-xl bg-gray-50 border border-gray-200">
                    <span class="text-xs font-bold text-gray-600"><i class="fas fa-shield-halved text-indigo-500 mr-1.5"></i>สถานะ Token ปัจจุบัน:</span>
                    <span id="updTokenStatusBadge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold border <?= $updHasToken ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' ?>">
                        <?php if ($updHasToken): ?>
                            <i class="fas fa-lock"></i> Token: <?= htmlspecialchars($updTokenMasked) ?> (<?= $updTokenSource === 'env' ? '.env' : 'DB' ?>)
                        <?php else: ?>
                            <i class="fas fa-circle-exclamation"></i> ยังไม่ได้ใส่ Token (ใช้งาน Public Repo ได้ปกติ)
                        <?php endif; ?>
                    </span>
                </div>

                <form id="formSystemUpdateConfig" onsubmit="saveSystemUpdateConfig(event)" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label for="updCfgRepo" class="block text-xs font-bold text-gray-700 mb-1.5">GitHub Repository (owner/repo)</label>
                            <input type="text" id="updCfgRepo" name="repo" required
                                   value="<?= htmlspecialchars($updCfg['repo'] ?? 'AnuchitZaza303/edusync') ?>"
                                   placeholder="owner/repo-name"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm font-mono text-gray-800 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                        </div>
                        <div>
                            <label for="updCfgBranch" class="block text-xs font-bold text-gray-700 mb-1.5">Branch หลัก</label>
                            <input type="text" id="updCfgBranch" name="branch" required
                                   value="<?= htmlspecialchars($updCfg['branch'] ?? 'main') ?>"
                                   placeholder="main"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm font-mono text-gray-800 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="updCfgToken" class="text-xs font-bold text-gray-700">
                                GitHub Personal Access Token <span class="font-normal text-gray-400">(จำเป็นสำหรับ Private Repo / เพิ่มโควตา API)</span>
                            </label>
                            <?php if ($updHasToken && $updTokenSource === 'db'): ?>
                                <button type="button" id="btnClearUpdToken" onclick="clearGithubUpdateToken()" class="text-xs font-bold text-red-600 hover:text-red-700 inline-flex items-center gap-1">
                                    <i class="fas fa-trash-alt"></i> ล้าง Token
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-amber-500 pointer-events-none">
                                <i class="fas fa-key text-xs"></i>
                            </span>
                            <input type="password" id="updCfgToken" name="token" autocomplete="new-password"
                                   placeholder="<?= $updHasToken ? 'เว้นว่างหากใช้ Token เดิม หรือวาง Token ใหม่เพื่อแทนที่' : 'วาง github_pat_... หรือ ghp_... (สิทธิ์ Contents: Read-only)' ?>"
                                   class="w-full bg-gray-50 border border-gray-200 rounded-xl pl-9 pr-3.5 py-2.5 text-sm font-mono text-gray-800 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all">
                        </div>
                        <p class="text-[11px] text-gray-400 mt-1">
                            * เข้ารหัส AES-256-GCM ก่อนบันทึกลงฐานข้อมูล ไม่แสดงค่ากลับที่หน้าเว็บ (หรือกำหนด <code class="text-gray-600">GITHUB_UPDATE_TOKEN</code> ใน <code class="text-gray-600">.env</code> ก็ได้)
                        </p>
                    </div>

                    <div class="flex items-center gap-3 p-3.5 rounded-xl bg-gray-50 border border-gray-200">
                        <input type="checkbox" id="updCfgAutoMigrate" name="auto_migrate" value="1" <?= !empty($updCfg['auto_migrate']) ? 'checked' : '' ?> class="w-4 h-4 text-indigo-600 rounded border-gray-300 focus:ring-indigo-500 cursor-pointer">
                        <label for="updCfgAutoMigrate" class="text-xs font-bold text-gray-700 cursor-pointer select-none">
                            ซิงค์ดัชนีฐานข้อมูล MongoDB อัตโนมัติหลังอัปเดต (MongoDB Index Sync)
                        </label>
                    </div>

                    <div>
                        <label for="updCfgExcludes" class="block text-xs font-bold text-gray-700 mb-1.5">ไฟล์/โฟลเดอร์ที่ยกเว้นเพิ่มเติม (เฉพาะเซิร์ฟเวอร์นี้)</label>
                        <textarea id="updCfgExcludes" name="exclude_paths" rows="4"
                                  placeholder="ระบุ path 1 บรรทัดต่อ 1 รายการ เช่น&#10;assets/custom/&#10;config_local.php"
                                  class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-xs font-mono text-gray-800 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all"><?= htmlspecialchars($updCfg['exclude_paths_raw'] ?? '') ?></textarea>
                    </div>

                    <div class="pt-4 border-t border-gray-100 flex items-center justify-between flex-wrap gap-2">
                        <button type="button" onclick="switchSystemUpdateView('check')" class="px-4 py-2.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold inline-flex items-center gap-1.5 transition-colors">
                            <i class="fas fa-arrow-left"></i> กลับหน้าตรวจสอบอัปเดต
                        </button>
                        <button type="submit" id="btnSaveUpdConfig" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-indigo-500/20 inline-flex items-center gap-2 transition-all">
                            <i class="fas fa-save"></i> บันทึกการตั้งค่า GitHub
                        </button>
                    </div>
                </form>
            </div>

            <!-- Right: Server Readiness & Protected Shield -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Server Readiness Checklist -->
                <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
                    <h3 class="text-sm font-black text-gray-900 pb-3 mb-3 border-b border-gray-100 flex items-center gap-2">
                        <i class="fas fa-microchip text-indigo-600"></i> ความพร้อมของเซิร์ฟเวอร์ (Health Check)
                    </h3>
                    <div id="updEnvChecksList" class="space-y-2">
                        <?php foreach (($updEnv['checks'] ?? []) as $chk): ?>
                            <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-gray-50 border border-gray-100 text-xs">
                                <div class="flex items-center gap-2 min-w-0">
                                    <i class="fas <?= !empty($chk['ok']) ? 'fa-circle-check text-emerald-500' : 'fa-circle-xmark text-red-500' ?> flex-shrink-0"></i>
                                    <span class="font-bold text-gray-800 truncate"><?= htmlspecialchars($chk['label'] ?? '') ?></span>
                                </div>
                                <span class="text-gray-500 text-right text-[11px]"><?= htmlspecialchars($chk['detail'] ?? '') ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Built-in Protected Shield -->
                <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
                    <h3 class="text-sm font-black text-gray-900 pb-3 mb-2 border-b border-gray-100 flex items-center gap-2">
                        <i class="fas fa-shield-halved text-emerald-600"></i> ไฟล์ที่ระบบป้องกันตายตัว (Protected Shield)
                    </h3>
                    <p class="text-xs text-gray-500 mb-3 leading-relaxed">
                        รายการด้านล่างจะถูกข้ามอัตโนมัติทุกครั้งที่อัปเดตหรือ Rollback ไม่มีวันถูกเขียนทับหรือลบเพื่อความปลอดภัยของข้อมูลจริงบนเซิร์ฟเวอร์
                    </p>
                    <div class="flex flex-wrap gap-1.5">
                        <?php foreach ($updProtected as $pItem): ?>
                            <code class="px-2 py-1 rounded-lg bg-gray-50 border border-gray-200 text-gray-700 font-mono text-[11px] font-semibold"><?= htmlspecialchars($pItem) ?></code>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
window.SYSTEM_UPDATE_INIT = <?php
    $encUpdInit = json_encode([
        'snapshots' => $updSnapshots,
        'history'   => $updHistory,
        'branch'    => $updCfg['branch'] ?? 'main',
        'repo'      => $updCfg['repo'] ?? 'AnuchitZaza303/edusync',
        'sub'       => $updSub,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    echo ($encUpdInit !== false ? $encUpdInit : '{}');
?>;
</script>
<script src="<?= BASE_URL ?>/assets/js/system_update.js?v=<?= @filemtime(BASE_PATH . '/assets/js/system_update.js') ?: time() ?>"></script>
