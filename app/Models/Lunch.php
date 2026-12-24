<?php
/**
 * EduSync - Model: Lunch
 * จัดการข้อมูลบันทึกการรับประทานอาหารกลางวันของนักเรียน
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use Exception;

class Lunch
{
    private MongoDB\Collection $collection;

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('lunch');
    }

    /**
     * ดึงข้อมูลการรับประทานอาหารกลางวันรายเดือนของห้อง
     * 
     * @param string $classroomId ไอดีห้องเรียน
     * @param string $academicYear ปีการศึกษา (เช่น 2567)
     * @param string $semester ภาคเรียน (เช่น 1)
     * @param string $yearMonth ปี-เดือน (เช่น 2026-12)
     */
    public function findMonthlyRecord(string $classroomId, string $academicYear, string $semester, string $yearMonth): ?array
    {
        $result = $this->collection->findOne([
            'classroom_id' => $classroomId,
            'academic_year' => $academicYear,
            'semester' => $semester,
            'year_month' => $yearMonth
        ]);
        return $result ? (array) $result : null;
    }

    /**
     * บันทึก/อัปเดตข้อมูลการรับประทานอาหารกลางวัน
     */
    public function saveMonthlyRecord(string $classroomId, string $academicYear, string $semester, string $yearMonth, array $records)
    {
        $filter = [
            'classroom_id' => $classroomId,
            'academic_year' => $academicYear,
            'semester' => $semester,
            'year_month' => $yearMonth
        ];

        $update = [
            '$set' => [
                'records' => $records,
                'updated_at' => new MongoDB\BSON\UTCDateTime()
            ],
            '$setOnInsert' => [
                'created_at' => new MongoDB\BSON\UTCDateTime()
            ]
        ];

        return $this->collection->updateOne($filter, $update, ['upsert' => true]);
    }

    /**
     * ดึงข้อมูลทั้งหมดของเดือนนั้น
     */
    public function findAllByMonth(string $academicYear, string $semester, string $yearMonth): array
    {
        $cursor = $this->collection->find([
            'academic_year' => $academicYear,
            'semester' => $semester,
            'year_month' => $yearMonth
        ]);

        $results = [];
        foreach ($cursor as $doc) {
            $results[] = (array) $doc;
        }
        return $results;
    }

    public function findSemesterRecords(string $classroomId, string $academicYear, string $semester): array
    {
        $cursor = $this->collection->find([
            'classroom_id' => $classroomId,
            'academic_year' => $academicYear,
            'semester' => $semester
        ], [
            'sort' => ['year_month' => 1]
        ]);

        $results = [];
        foreach ($cursor as $doc) {
            $results[] = (array) $doc;
        }
        return $results;
    }
}
