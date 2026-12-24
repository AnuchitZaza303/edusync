<?php
/**
 * EduSync - Database Index Initializer
 * สคริปต์สร้าง Indexes บน MongoDB เพื่อเพิ่มประสิทธิภาพและความเร็วในการค้นหาข้อมูล
 */

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/vendor/autoload.php';

use App\Core\Database;

echo "=== เริ่มต้นสร้าง MongoDB Indexes สำหรับ EduSync ===" . PHP_EOL . PHP_EOL;

try {
    $db = Database::getInstance()->getDB();

    // 1. Collection: users
    echo "1. กำลังสร้าง Index ใน Collection 'users'..." . PHP_EOL;
    $users = $db->selectCollection('users');
    $users->createIndex(['username' => 1], ['unique' => true, 'name' => 'idx_username_unique']);
    $users->createIndex(['email' => 1], ['name' => 'idx_email']);
    $users->createIndex(['role' => 1], ['name' => 'idx_role']);
    echo "   - สำเร็จ: idx_username_unique, idx_email, idx_role" . PHP_EOL;

    // 2. Collection: students
    echo "2. กำลังสร้าง Index ใน Collection 'students'..." . PHP_EOL;
    $students = $db->selectCollection('students');
    $students->createIndex(['level' => 1, 'room' => 1], ['name' => 'idx_level_room']);
    $students->createIndex(['level' => 1, 'room' => 1, 'is_active' => 1], ['name' => 'idx_level_room_active']);
    $students->createIndex(['student_code' => 1], ['name' => 'idx_student_code']);
    echo "   - สำเร็จ: idx_level_room, idx_level_room_active, idx_student_code" . PHP_EOL;

    // 3. Collection: classrooms
    echo "3. กำลังสร้าง Index ใน Collection 'classrooms'..." . PHP_EOL;
    $classrooms = $db->selectCollection('classrooms');
    $classrooms->createIndex(['level' => 1, 'room' => 1], ['name' => 'idx_level_room']);
    $classrooms->createIndex(['teacher_id' => 1], ['name' => 'idx_teacher_id']);
    $classrooms->createIndex(['teacher_id_2' => 1], ['name' => 'idx_teacher_id_2']);
    echo "   - สำเร็จ: idx_level_room, idx_teacher_id, idx_teacher_id_2" . PHP_EOL;

    // 4. Collection: academic_years
    echo "4. กำลังสร้าง Index ใน Collection 'academic_years'..." . PHP_EOL;
    $academicYears = $db->selectCollection('academic_years');
    $academicYears->createIndex(['is_current' => 1], ['name' => 'idx_is_current']);
    $academicYears->createIndex(['year' => 1, 'semester' => 1], ['name' => 'idx_year_semester']);
    echo "   - สำเร็จ: idx_is_current, idx_year_semester" . PHP_EOL;

    // 5. Monthly Activity Collections
    $monthlyCollections = [
        'attendance' => 'idx_attendance_lookup',
        'milk' => 'idx_milk_lookup',
        'lunch' => 'idx_lunch_lookup',
        'toothbrush' => 'idx_toothbrush_lookup',
        'growth_records' => 'idx_growth_lookup',
        'savings' => 'idx_savings_lookup'
    ];

    $i = 5;
    foreach ($monthlyCollections as $colName => $idxName) {
        echo "{$i}. กำลังสร้าง Index ใน Collection '{$colName}'..." . PHP_EOL;
        $col = $db->selectCollection($colName);
        $col->createIndex(
            [
                'classroom_id' => 1,
                'academic_year' => 1,
                'semester' => 1,
                'year_month' => 1
            ],
            ['name' => $idxName]
        );
        echo "   - สำเร็จ: {$idxName}" . PHP_EOL;
        $i++;
    }

    echo PHP_EOL . "=== สร้าง MongoDB Indexes ทั้งหมดเรียบร้อยแล้ว 100% ===" . PHP_EOL;

} catch (Exception $e) {
    echo "เกิดข้อผิดพลาดในการสร้าง Index: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
