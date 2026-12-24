<?php
/**
 * EduSync - Model: CurriculumIndicator
 * จัดการตัวชี้วัดรายวิชาตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน พ.ศ. 2551 (ฉบับปรับปรุง 2560)
 * สำหรับฝ่ายวิชาการ เพื่อให้ครูผู้สอนเลือกนำไปใช้ในการบันทึกคะแนนตัวชี้วัด (ปพ.5)
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Exception;

class CurriculumIndicator
{
    private MongoDB\Collection $collection;

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('curriculum_indicators');
        $this->ensureIndexes();
        $this->seedDefaultsIfEmpty();
    }

    private function ensureIndexes(): void
    {
        try {
            $this->collection->createIndex([
                'level'         => 1,
                'learning_area' => 1,
                'order'         => 1
            ]);
            $this->collection->createIndex(['indicator_code' => 1]);
            $this->collection->createIndex(['subject_code' => 1]);
        } catch (Exception $e) {
            // Ignore index creation errors
        }
    }

    /**
     * ดึงตัวชี้วัดตามระดับชั้นและกลุ่มสาระการเรียนรู้
     */
    public function getByLevelAndArea(string $level, string $learningArea): array
    {
        $normLevel = $this->normalizeLevel($level);
        $cursor = $this->collection->find([
            'level'         => $normLevel,
            'learning_area' => trim($learningArea)
        ], [
            'sort' => ['order' => 1, 'indicator_code' => 1]
        ]);

        $results = [];
        foreach ($cursor as $doc) {
            $results[] = (array) $doc;
        }
        return $results;
    }

    /**
     * ดึงตัวชี้วัดสำหรับรายวิชาที่ระบุ (ค้นจากกลุ่มสาระและระดับชั้น)
     */
    public function getBySubject(array $subject): array
    {
        $level = $this->normalizeLevel($subject['level'] ?? '');
        $learningArea = trim($subject['learning_area'] ?? '');
        $code = trim($subject['code'] ?? '');

        // 1. ลองค้นหาตาม subject_code ก่อนถ้ามี
        if (!empty($code)) {
            $byCode = iterator_to_array($this->collection->find([
                'subject_code' => $code
            ], ['sort' => ['order' => 1]]));
            if (!empty($byCode)) {
                return array_map(fn($d) => (array)$d, $byCode);
            }
        }

        // 2. ค้นหาตามระดับชั้นและกลุ่มสาระ
        return $this->getByLevelAndArea($level, $learningArea);
    }

    /**
     * ดึงรายการตัวชี้วัดทั้งหมด กรองตามระดับชั้นและกลุ่มสาระ
     */
    public function findAll(?string $level = null, ?string $learningArea = null): array
    {
        $filter = [];
        if (!empty($level) && $level !== 'all') {
            $filter['level'] = $this->normalizeLevel($level);
        }
        if (!empty($learningArea) && $learningArea !== 'all') {
            $filter['learning_area'] = trim($learningArea);
        }

        $cursor = $this->collection->find($filter, [
            'sort' => ['level' => 1, 'learning_area' => 1, 'order' => 1]
        ]);

        $results = [];
        foreach ($cursor as $doc) {
            $results[] = (array) $doc;
        }
        return $results;
    }

    /**
     * ค้นหาตาม ID
     */
    public function findById(string $id): ?array
    {
        try {
            $doc = $this->collection->findOne(['_id' => new ObjectId($id)]);
            return $doc ? (array) $doc : null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * สร้างตัวชี้วัดใหม่
     */
    public function create(array $data): string
    {
        $insertData = [
            'learning_area'  => trim($data['learning_area'] ?? ''),
            'level'          => $this->normalizeLevel($data['level'] ?? ''),
            'subject_code'   => trim($data['subject_code'] ?? ''),
            'subject_name'   => trim($data['subject_name'] ?? ''),
            'standard_code'  => trim($data['standard_code'] ?? ''),
            'standard_name'  => trim($data['standard_name'] ?? ''),
            'indicator_code' => trim($data['indicator_code'] ?? ''),
            'indicator_name' => trim($data['indicator_name'] ?? ''),
            'description'    => trim($data['description'] ?? ''),
            'order'          => (int) ($data['order'] ?? 1),
            'default_score'  => (float) ($data['default_score'] ?? 20),
            'is_active'      => true,
            'created_at'     => new UTCDateTime(),
            'updated_at'     => new UTCDateTime()
        ];

        $res = $this->collection->insertOne($insertData);
        return (string) $res->getInsertedId();
    }

    /**
     * อัปเดตตัวชี้วัด
     */
    public function update(string $id, array $data): bool
    {
        try {
            $updateData = [];
            foreach (['learning_area', 'level', 'subject_code', 'subject_name', 'standard_code', 'standard_name', 'indicator_code', 'indicator_name', 'description', 'order', 'default_score', 'is_active'] as $key) {
                if (isset($data[$key])) {
                    if ($key === 'level') {
                        $updateData[$key] = $this->normalizeLevel($data[$key]);
                    } elseif ($key === 'order') {
                        $updateData[$key] = (int) $data[$key];
                    } elseif ($key === 'default_score') {
                        $updateData[$key] = (float) $data[$key];
                    } else {
                        $updateData[$key] = $data[$key];
                    }
                }
            }
            $updateData['updated_at'] = new UTCDateTime();

            $res = $this->collection->updateOne(
                ['_id' => new ObjectId($id)],
                ['$set' => $updateData]
            );
            return $res->getModifiedCount() > 0 || $res->getMatchedCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * ลบตัวชี้วัด
     */
    public function delete(string $id): bool
    {
        try {
            $res = $this->collection->deleteOne(['_id' => new ObjectId($id)]);
            return $res->getDeletedCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * จัดรูปแบบชื่อระดับชั้นให้อยู่ในรูป ป.1 - ป.6
     */
    private function normalizeLevel(string $level): string
    {
        $level = trim($level);
        if (is_numeric($level)) {
            return "ป.{$level}";
        }
        if (strpos($level, 'ประถมศึกษาปีที่ ') !== false) {
            return str_replace('ประถมศึกษาปีที่ ', 'ป.', $level);
        }
        return $level;
    }

    /**
     * ตรวจสอบและนำเข้าข้อมูลตัวชี้วัดมาตรฐานอัตโนมัติหากยังไม่มีข้อมูล
     */
    public function seedDefaultsIfEmpty(): int
    {
        try {
            $count = $this->collection->countDocuments([]);
            if ($count === 0) {
                return $this->seedDefaults();
            }
            return 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * คืนค่า/นำเข้าตัวชี้วัดมาตรฐานหลักสูตรแกนกลาง 2551 (ฉบับปรับปรุง 2560) สำหรับ ป.1 - ป.6
     */
    public function seedDefaults(?string $level = null): int
    {
        if (!empty($level) && $level !== 'all') {
            $norm = $this->normalizeLevel($level);
            $this->collection->deleteMany(['level' => $norm]);
            $defaults = \App\Data\StandardCurriculumData::getForGrade($norm);
        } else {
            $this->collection->deleteMany([]);
            $defaults = \App\Data\StandardCurriculumData::getAll();
        }
        
        $inserted = 0;
        $batch = [];
        $now = new UTCDateTime();

        foreach ($defaults as $item) {
            $item['is_active'] = true;
            $item['created_at'] = $now;
            $item['updated_at'] = $now;
            $batch[] = $item;
            $inserted++;

            if (count($batch) >= 100) {
                $this->collection->insertMany($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            $this->collection->insertMany($batch);
        }

        return $inserted;
    }

    /**
     * ข้อมูลตัวชี้วัดมาตรฐานกระทรวงศึกษาธิการ (หลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน)
     */
    public function getDefaultCurriculumData(?string $level = null): array
    {
        if (!empty($level) && $level !== 'all') {
            return \App\Data\StandardCurriculumData::getForGrade($this->normalizeLevel($level));
        }
        return \App\Data\StandardCurriculumData::getAll();
    }
}
