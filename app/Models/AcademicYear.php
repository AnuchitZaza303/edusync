<?php
/**
 * EduSync - Model: AcademicYear
 * จัดการข้อมูลปีการศึกษาใน MongoDB collection 'academic_years'
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use Exception;

class AcademicYear
{
    private MongoDB\Collection $collection;

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('academic_years');
    }

    /**
     * สร้างปีการศึกษาใหม่
     */
    public function create(array $data): MongoDB\InsertOneResult
    {
        $document = [
            'year'       => $data['year'],
            'semester'   => $data['semester'],
            'start_date' => $data['start_date'] ?? null,
            'end_date'   => $data['end_date'] ?? null,
            'is_current' => false,
            'created_at' => new MongoDB\BSON\UTCDateTime(),
        ];

        return $this->collection->insertOne($document);
    }

    /**
     * ดึงรายการปีการศึกษาทั้งหมด
     */
    public function findAll(): array
    {
        $cursor = $this->collection->find([], [
            'sort' => ['year' => -1, 'semester' => -1]
        ]);

        $years = [];
        foreach ($cursor as $doc) {
            $years[] = (array) $doc;
        }
        return $years;
    }

    private function parseObjectId(string $id): MongoDB\BSON\ObjectId
    {
        $id = trim($id);
        if (!preg_match('/^[a-fA-F0-9]{24}$/', $id)) {
            throw new \InvalidArgumentException('รหัสอ้างอิงปีการศึกษาไม่ถูกต้อง');
        }
        return new MongoDB\BSON\ObjectId($id);
    }

    /**
     * ค้นหาจาก ID
     */
    public function findById(string $id): ?array
    {
        try {
            $result = $this->collection->findOne(['_id' => $this->parseObjectId($id)]);
            return $result ? (array) $result : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * อัปเดตข้อมูลปีการศึกษา
     */
    public function update(string $id, array $data): MongoDB\UpdateResult
    {
        $oid = $this->parseObjectId($id);
        $updateData = [
            'year'       => $data['year'],
            'semester'   => $data['semester'],
            'start_date' => $data['start_date'] ?? null,
            'end_date'   => $data['end_date'] ?? null,
            'updated_at' => new MongoDB\BSON\UTCDateTime(),
        ];

        return $this->collection->updateOne(
            ['_id' => $oid],
            ['$set' => $updateData]
        );
    }

    /**
     * ตั้งให้เป็นปีการศึกษาปัจจุบัน
     */
    public function setCurrent(string $id): void
    {
        // ตรวจสอบรหัสอ้างอิงและยืนยันว่ามีข้อมูลอยู่จริงก่อนรีเซ็ตทุกภาคเรียน
        $oid = $this->parseObjectId($id);
        $target = $this->collection->findOne(['_id' => $oid]);
        if (!$target) {
            throw new \InvalidArgumentException('ไม่พบปีการศึกษาที่ต้องการตั้งค่า');
        }

        // 1. รีเซ็ตทุกรายการให้ is_current = false
        $this->collection->updateMany(
            [],
            ['$set' => ['is_current' => false]]
        );

        // 2. ตั้งรายการที่เลือกให้ is_current = true
        $this->collection->updateOne(
            ['_id' => $oid],
            ['$set' => ['is_current' => true]]
        );
    }

    /**
     * ดึงปีการศึกษาปัจจุบัน
     */
    public function getCurrent(): ?array
    {
        $result = $this->collection->findOne(['is_current' => true]);
        return $result ? (array) $result : null;
    }

    /**
     * ลบปีการศึกษา
     */
    public function delete(string $id): MongoDB\DeleteResult
    {
        return $this->collection->deleteOne(['_id' => $this->parseObjectId($id)]);
    }
}
