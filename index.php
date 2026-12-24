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

// โหลดการตั้งค่าระบบเพื่อเก็บไว้ใน Cache ชั่วคราว
try {
    SystemSetting::getAll();
} catch (\Exception $e) {
    error_log("SystemSetting load error: " . $e->getMessage());
}

// ส่งต่อ URL ให้ระบบ Router เป็นคนจัดการ
Router::dispatch($url);

