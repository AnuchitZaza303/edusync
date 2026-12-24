<?php
/**
 * EduSync - Seed Script: สร้าง Admin Account เริ่มต้น
 * 
 * รัน: /Applications/XAMPP/xamppfiles/bin/php seeds/admin_seed.php
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';

echo "========================================\n";
echo "  EduSync - Admin Seed Script\n";
echo "========================================\n\n";

$userModel = new User();

// ตรวจสอบว่ามี admin อยู่แล้วหรือไม่
$existingAdmin = $userModel->findByUsername('admin');

if ($existingAdmin) {
    echo "⚠️  Admin account (username: admin) มีอยู่แล้ว!\n";
    echo "   ข้ามการสร้าง...\n\n";
} else {
    try {
        $userModel->create([
            'username'   => 'admin',
            'first_name' => 'ผู้ดูแล',
            'last_name'  => 'ระบบ',
            'email'      => 'admin@edusync.local',
            'password'   => 'Admin@1234',
            'role'       => 'admin',
        ]);

        echo "✅  สร้าง Admin account สำเร็จ!\n";
        echo "   Username: admin\n";
        echo "   Password: Admin@1234\n";
        echo "   Role:     admin\n\n";
    } catch (Exception $e) {
        echo "❌  เกิดข้อผิดพลาด: " . $e->getMessage() . "\n\n";
        exit(1);
    }
}

echo "========================================\n";
echo "  เสร็จสิ้น!\n";
echo "========================================\n";
