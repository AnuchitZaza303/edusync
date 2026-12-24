<?php
/**
 * EduSync - Entry Point & Application Bootstrap
 * ระบบบริหารจัดการธุรการชั้นเรียน
 */

// Base Path
define('BASE_PATH', __DIR__);

// โหลดไฟล์ .env ถ้ามี
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $val) = explode('=', $line, 2);
            $key = trim($key);
            $val = trim(trim($val), '"\'');
            putenv("$key=$val");
            $_ENV[$key] = $val;
            $_SERVER[$key] = $val;
        }
    }
}

// จัดการการแสดงผลและบันทึก Error ตามโหมดสภาพแวดล้อม
$appEnv = getenv('APP_ENV') ?: 'production';
if ($appEnv === 'production') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
} else {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
}

ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/php_errors.log');

// กำหนด Security Headers มาตรฐานสำหรับ Production
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ตั้งค่า Session Cookie ให้ปลอดภัย (HttpOnly, SameSite=Lax)
if (session_status() === PHP_SESSION_NONE) {
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// ตรวจจับและกำหนด BASE_URL อัตโนมัติ (รองรับทั้ง Root Domain และ Subdirectory)
if (!defined('BASE_URL')) {
    $configuredBaseUrl = getenv('BASE_URL');
    if ($configuredBaseUrl !== false && $configuredBaseUrl !== '') {
        define('BASE_URL', rtrim($configuredBaseUrl, '/'));
    } else {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $detectedBaseUrl = ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '') ? '' : $scriptDir;
        if ($detectedBaseUrl === '' && isset($_SERVER['REQUEST_URI'])) {
            $reqUri = $_SERVER['REQUEST_URI'];
            if (strpos($reqUri, '/EduSync') === 0) {
                $detectedBaseUrl = '/EduSync';
            } elseif (strpos($reqUri, '/edusync') === 0) {
                $detectedBaseUrl = '/edusync';
            }
        }
        define('BASE_URL', $detectedBaseUrl);
    }
}

// Autoload Composer
require_once BASE_PATH . '/vendor/autoload.php';

use App\Models\SystemSetting;
use App\Models\SystemUpdater;
use App\Core\Router;

// รับ URL ที่ผู้ใช้กรอกเข้ามา
if (isset($_GET['url']) && $_GET['url'] !== '') {
    $url = rtrim($_GET['url'], '/');
} else {
    // Fallback สำหรับ Web Server (เช่น Nginx) ที่ไม่มี param url=
    $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
    if (defined('BASE_URL') && BASE_URL !== '' && strpos($requestUri, BASE_URL) === 0) {
        $requestUri = substr($requestUri, strlen(BASE_URL));
    }
    $requestUri = preg_replace('#^/index\.php#', '', $requestUri);
    $url = trim($requestUri, '/');
}

// ตรวจสอบ Maintenance Mode ขณะกำลังอัปเดต/ย้อนกลับไฟล์ระบบ (ยกเว้น endpoint อัปเดตเองเพื่อให้ติดตามความคืบหน้าได้)
if (strpos($url, 'settings/update-') !== 0) {
    $maintInfo = SystemUpdater::getActiveMaintenanceInfo(BASE_PATH);
    if ($maintInfo !== null) {
        http_response_code(503);
        header('Retry-After: 10');
        $mMsg = htmlspecialchars((string)($maintInfo['message'] ?? 'ระบบกำลังอัปเดต กรุณารอสักครู่...'));
        echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">'
            . '<meta http-equiv="refresh" content="5"><title>กำลังอัปเดตระบบ - EduSync</title>'
            . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f0f4f8;font-family:system-ui,-apple-system,sans-serif;color:#1e293b;padding:24px;}'
            . '.card{max-width:440px;width:100%;background:#fff;border-radius:20px;padding:32px;text-align:center;box-shadow:0 12px 35px rgba(15,23,42,.08);border:1px solid #e2e8f0;}'
            . '.spin{width:42px;height:42px;border:4px solid #dbeafe;border-top-color:#2563eb;border-radius:50%;margin:0 auto 16px;animation:s 0.9s linear infinite;}'
            . '@keyframes s{to{transform:rotate(360deg)}}</style></head><body><div class="card"><div class="spin"></div>'
            . '<h1 style="margin:0 0 8px;font-size:20px;">กำลังปรับปรุงระบบชั่วคราว</h1>'
            . '<p style="margin:0;color:#64748b;font-size:14px;">' . $mMsg . '</p>'
            . '<p style="margin:14px 0 0;color:#94a3b8;font-size:12px;">หน้านี้จะรีเฟรชอัตโนมัติใน 5 วินาที...</p></div></body></html>';
        exit;
    }
}

// โหลดการตั้งค่าระบบเพื่อเก็บไว้ใน Cache ชั่วคราว
try {
    SystemSetting::getAll();
} catch (\Exception $e) {
    error_log("SystemSetting load error: " . $e->getMessage());
}

// ส่งต่อ URL ให้ระบบ Router เป็นคนจัดการ
Router::dispatch($url);

