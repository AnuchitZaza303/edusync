<?php
/**
 * EduSync - Config: MongoDB Database Connection
 * ใช้ Singleton pattern สำหรับการเชื่อมต่อ MongoDB
 */

namespace App\Core;

use Exception;
use MongoDB;

class Database
{
    private static ?Database $instance = null;
    private MongoDB\Client $client;
    private MongoDB\Database $db;

    private function __construct()
    {
        self::loadEnv();

        $uri = getenv('MONGODB_URI') ?: ($_ENV['MONGODB_URI'] ?? ($_SERVER['MONGODB_URI'] ?? ''));
        $dbName = getenv('MONGODB_DB') ?: ($_ENV['MONGODB_DB'] ?? ($_SERVER['MONGODB_DB'] ?? ''));

        if (empty($uri) || empty($dbName)) {
            error_log('Database Configuration Error: MONGODB_URI or MONGODB_DB is missing in .env');
            http_response_code(500);
            echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><title>ข้อผิดพลาดการตั้งค่า</title>'
                . '<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">'
                . '</head><body class="bg-gray-100 flex items-center justify-center min-h-screen p-4 font-sans">'
                . '<div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-8 text-center">'
                . '<div class="w-16 h-16 bg-yellow-100 text-yellow-500 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl font-bold">!</div>'
                . '<h1 class="text-xl font-bold text-gray-800 mb-2">ไม่พบการตั้งค่าฐานข้อมูล</h1>'
                . '<p class="text-sm text-gray-600 mb-6">กรุณากำหนดค่า MONGODB_URI และ MONGODB_DB ในไฟล์ .env ให้ถูกต้อง</p>'
                . '</div></body></html>';
            exit;
        }

        try {
            $this->client = new MongoDB\Client($uri);
            $this->db = $this->client->selectDatabase($dbName);
        } catch (Exception $e) {
            error_log('Database Connection Error: ' . $e->getMessage());
            
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล กรุณาติดต่อผู้ดูแลระบบ']);
                exit;
            }

            http_response_code(500);
            echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><title>ข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล</title>'
                . '<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">'
                . '</head><body class="bg-gray-100 flex items-center justify-center min-h-screen p-4 font-sans">'
                . '<div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-8 text-center">'
                . '<div class="w-16 h-16 bg-red-100 text-red-500 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl font-bold">!</div>'
                . '<h1 class="text-xl font-bold text-gray-800 mb-2">ไม่สามารถเชื่อมต่อฐานข้อมูลได้</h1>'
                . '<p class="text-sm text-gray-600 mb-6">ระบบไม่สามารถเชื่อมต่อกับฐานข้อมูลได้ในขณะนี้ กรุณาตรวจสอบการตั้งค่าหรือติดต่อผู้ดูแลระบบ</p>'
                . '<a href="javascript:location.reload()" class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-xl font-bold text-sm shadow transition">ลองใหม่อีกครั้ง</a>'
                . '</div></body></html>';
            exit;
        }
    }

    /**
     * โหลดค่าตัวแปรจากไฟล์ .env (ถ้ายังไม่ได้โหลด)
     */
    private static function loadEnv(): void
    {
        if (getenv('MONGODB_URI') !== false || isset($_ENV['MONGODB_URI'])) {
            return;
        }

        $baseDir = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $envPath = $baseDir . '/.env';

        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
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
    }

    /**
     * Singleton: คืนค่า instance เดียวของ Database
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    /**
     * คืนค่า MongoDB Database object
     */
    public function getDB(): MongoDB\Database
    {
        return $this->db;
    }

    /**
     * คืนค่า collection จากชื่อที่กำหนด
     */
    public function getCollection(string $name): MongoDB\Collection
    {
        return $this->db->selectCollection($name);
    }

    // ป้องกันการ clone และ unserialize
    private function __clone() {}
    public function __wakeup()
    {
        throw new Exception("Cannot unserialize singleton");
    }
}
