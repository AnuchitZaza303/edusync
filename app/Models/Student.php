<?php
/**
 * EduSync - Model: Student
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use Exception;

class Student
{
    private MongoDB\Collection $collection;

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('students');
    }

    /**
     * ดึงข้อมูลนักเรียนทั้งหมด
     */
    public function findAll(): array
    {
        $cursor = $this->collection->find([], [
            'sort' => ['class' => 1, 'student_id' => 1]
        ]);

        $students = [];
        foreach ($cursor as $doc) {
            $students[] = (array) $doc;
        }
        return $students;
    }

    /**
     * สร้างข้อมูลนักเรียนใหม่
     */
    public function create(array $data)
    {
        $data['created_at'] = new MongoDB\BSON\UTCDateTime();
        return $this->collection->insertOne($data);
    }

    private function parseObjectId(string $id): MongoDB\BSON\ObjectId
    {
        $id = trim($id);
        if (!preg_match('/^[a-fA-F0-9]{24}$/', $id)) {
            throw new \InvalidArgumentException('รหัสอ้างอิงนักเรียนไม่ถูกต้อง');
        }
        return new MongoDB\BSON\ObjectId($id);
    }

    /**
     * ค้นหานักเรียนจาก MongoDB ObjectId
     */
    public function findById(string $id): ?array
    {
        try {
            $doc = $this->collection->findOne(['_id' => $this->parseObjectId($id)]);
            return $doc ? (array) $doc : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * ค้นหานักเรียนจากรหัสนักเรียน
     */
    public function findByStudentId(string $studentId)
    {
        return $this->collection->findOne(['student_id' => $studentId]);
    }

    /**
     * ค้นหานักเรียนจากชั้นและห้อง
     */
    public function findByLevelAndRoom(string $level, string $room): array
    {
        $cursor = $this->collection->find([
            'class' => $level,
            'raw_data.ห้อง' => $room,
            '$or' => [
                ['status' => 'กำลังศึกษา'],
                ['status' => ['$exists' => false]],
                ['status' => null]
            ]
        ]);

        $students = [];
        foreach ($cursor as $doc) {
            $students[] = (array) $doc;
        }

        // เรียงลำดับนักเรียน: ชายขึ้นก่อน หญิงตามหลัง และเรียงตามเลขประจำตัวจากน้อยไปมาก
        usort($students, function($a, $b) {
            $getGenderCode = function($student) {
                $prefix = $student['prefix'] ?? '';
                if ($prefix === 'เด็กชาย' || $prefix === 'นาย') return 1;
                if ($prefix === 'เด็กหญิง' || $prefix === 'นางสาว' || $prefix === 'นาง') return 2;
                
                $rawGender = $student['raw_data']['เพศ'] ?? '';
                if ($rawGender === 'ชาย') return 1;
                if ($rawGender === 'หญิง') return 2;
                
                return 3; // ไม่ระบุ
            };

            $genderA = $getGenderCode($a);
            $genderB = $getGenderCode($b);

            if ($genderA !== $genderB) {
                return $genderA <=> $genderB;
            }

            // ถ้าเพศเดียวกัน ให้เรียงตามเลขประจำตัว (จากน้อยไปมาก)
            $idA = (int)($a['student_id'] ?? 0);
            $idB = (int)($b['student_id'] ?? 0);

            return $idA <=> $idB;
        });

        return $students;
    }

    /**
     * นำเข้าข้อมูลนักเรียนทีละหลายคน
     */
    public function insertMany(array $documents)
    {
        foreach ($documents as &$doc) {
            $doc['created_at'] = new MongoDB\BSON\UTCDateTime();
        }
        if (empty($documents)) {
            return false;
        }
        return $this->collection->insertMany($documents);
    }

    /**
     * ลบข้อมูลนักเรียนทั้งหมด (สำหรับล้างข้อมูลเก่า)
     */
    public function deleteAll()
    {
        return $this->collection->deleteMany([]);
    }

    /**
     * ลบนักเรียนจาก ID
     */
    public function delete(string $id)
    {
        return $this->collection->deleteOne([
            '_id' => $this->parseObjectId($id)
        ]);
    }

    /**
     * อัปเดตข้อมูลนักเรียนหลายรายการ (สำหรับเลื่อนชั้น)
     */
    public function updateMany(array $filter, array $update)
    {
        return $this->collection->updateMany($filter, $update);
    }

    /**
     * อัปเดตข้อมูลนักเรียนรายบุคคล
     */
    public function update(string $id, array $data)
    {
        return $this->collection->updateOne(
            ['_id' => $this->parseObjectId($id)],
            ['$set' => $data]
        );
    }
}
