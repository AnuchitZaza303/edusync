<?php
/**
 * EduSync - Model: Classroom
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use Exception;

class Classroom
{
    private MongoDB\Collection $collection;

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('classrooms');
    }

    /**
     * ดึงห้องเรียนทั้งหมด
     */
    public function findAll(): array
    {
        $cursor = $this->collection->find([], [
            'sort' => ['level' => 1, 'room' => 1]
        ]);

        $classrooms = [];
        foreach ($cursor as $doc) {
            $classrooms[] = (array) $doc;
        }
        return $classrooms;
    }

    /**
     * ค้นหาห้องเรียนจาก ID
     */
    public function findById(string $id): ?array
    {
        try {
            $result = $this->collection->findOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
            return $result ? (array) $result : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * ค้นหาห้องเรียนทั้งหมดที่เป็นครูประจำชั้น
     */
    public function findByTeacher(string $teacherId): array
    {
        $cursor = $this->collection->find([
            '$or' => [
                ['teacher_id' => $teacherId],
                ['teacher_id_2' => $teacherId]
            ]
        ], [
            'sort' => ['level' => 1, 'room' => 1]
        ]);

        $classrooms = [];
        foreach ($cursor as $doc) {
            $classrooms[] = (array) $doc;
        }
        return $classrooms;
    }

    /**
     * สร้างห้องเรียนใหม่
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
            throw new \InvalidArgumentException('รหัสอ้างอิงห้องเรียนไม่ถูกต้อง');
        }
        return new MongoDB\BSON\ObjectId($id);
    }

    /**
     * อัปเดตข้อมูลห้องเรียน (เช่น เปลี่ยนครูประจำชั้น)
     */
    public function update(string $id, array $data)
    {
        $oid = $this->parseObjectId($id);
        $data['updated_at'] = new MongoDB\BSON\UTCDateTime();
        return $this->collection->updateOne(
            ['_id' => $oid],
            ['$set' => $data]
        );
    }

    /**
     * ลบห้องเรียน
     */
    public function delete(string $id)
    {
        return $this->collection->deleteOne([
            '_id' => $this->parseObjectId($id)
        ]);
    }
}
