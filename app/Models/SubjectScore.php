<?php
/**
 * EduSync - Model: SubjectScore
 * จัดการข้อมูลการตั้งค่าตัวชี้วัดและบันทึกคะแนนรายวิชา (ปพ.5)
 * ดึงสัดส่วนคะแนนระหว่างเรียน : ปลายภาค (เช่น 70:30) จากฝ่ายวิชาการ
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Exception;

class SubjectScore
{
    private MongoDB\Collection $collection;

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('subject_scores');
        $this->ensureIndexes();
    }

    private function ensureIndexes(): void
    {
        try {
            $this->collection->createIndex([
                'subject_id'    => 1,
                'classroom_id'  => 1,
                'academic_year' => 1,
                'semester'      => 1
            ], ['unique' => true]);
        } catch (Exception $e) {
            // Ignore if index already exists
        }
    }

    /**
     * ดึงเอกสารบันทึกคะแนนของรายวิชาในห้องเรียนและปีการศึกษาที่ระบุ
     */
    public function getRecord(string $subjectId, string $classroomId, string $academicYear, string $semester): ?array
    {
        $result = $this->collection->findOne([
            'subject_id'    => (string) $subjectId,
            'classroom_id'  => (string) $classroomId,
            'academic_year' => (string) $academicYear,
            'semester'      => (string) $semester
        ]);

        if (!$result) {
            return null;
        }

        $data = (array) $result;
        if (isset($data['indicators']) && is_iterable($data['indicators'])) {
            $data['indicators'] = iterator_to_array($data['indicators']);
            foreach ($data['indicators'] as $k => $ind) {
                $data['indicators'][$k] = (array) $ind;
            }
        }
        if (isset($data['scores']) && is_iterable($data['scores'])) {
            $data['scores'] = iterator_to_array($data['scores']);
            foreach ($data['scores'] as $sid => $sc) {
                $scArr = (array) $sc;
                if (isset($scArr['indicators']) && is_iterable($scArr['indicators'])) {
                    $scArr['indicators'] = iterator_to_array($scArr['indicators']);
                }
                $data['scores'][$sid] = $scArr;
            }
        }

        return $data;
    }

    /**
     * บันทึกหรืออัปเดตข้อมูลคะแนน/ตัวชี้วัด
     */
    public function saveRecord(string $subjectId, string $classroomId, string $academicYear, string $semester, array $data): MongoDB\UpdateResult
    {
        $filter = [
            'subject_id'    => (string) $subjectId,
            'classroom_id'  => (string) $classroomId,
            'academic_year' => (string) $academicYear,
            'semester'      => (string) $semester
        ];

        $updateData = $data;
        $updateData['updated_at'] = new UTCDateTime();

        $update = [
            '$set' => $updateData,
            '$setOnInsert' => [
                'created_at' => new UTCDateTime()
            ]
        ];

        return $this->collection->updateOne($filter, $update, ['upsert' => true]);
    }

    /**
     * กำหนดตัวชี้วัดเริ่มต้นตามสัดส่วนคะแนนระหว่างเรียน (เช่น 70 คะแนน)
     */
    public static function getDefaultIndicators(int $midtermRatio = 70): array
    {
        if ($midtermRatio === 70) {
            return [
                ['id' => 'ind_1', 'code' => 'ตชว.1', 'name' => 'ตัวชี้วัดที่ 1 (ความรู้ความเข้าใจ)', 'max_score' => 25],
                ['id' => 'ind_2', 'code' => 'ตชว.2', 'name' => 'ตัวชี้วัดที่ 2 (ทักษะและกระบวนการ)', 'max_score' => 25],
                ['id' => 'ind_3', 'code' => 'ตชว.3', 'name' => 'ตัวชี้วัดที่ 3 (ภาระงาน/ชิ้นงาน)', 'max_score' => 20]
            ];
        }

        if ($midtermRatio === 80) {
            return [
                ['id' => 'ind_1', 'code' => 'ตชว.1', 'name' => 'ตัวชี้วัดที่ 1 (ความรู้ความเข้าใจ)', 'max_score' => 30],
                ['id' => 'ind_2', 'code' => 'ตชว.2', 'name' => 'ตัวชี้วัดที่ 2 (ทักษะกระบวนการ)', 'max_score' => 30],
                ['id' => 'ind_3', 'code' => 'ตชว.3', 'name' => 'ตัวชี้วัดที่ 3 (ภาระงาน/ชิ้นงาน)', 'max_score' => 20]
            ];
        }

        if ($midtermRatio === 60) {
            return [
                ['id' => 'ind_1', 'code' => 'ตชว.1', 'name' => 'ตัวชี้วัดที่ 1', 'max_score' => 20],
                ['id' => 'ind_2', 'code' => 'ตชว.2', 'name' => 'ตัวชี้วัดที่ 2', 'max_score' => 20],
                ['id' => 'ind_3', 'code' => 'ตชว.3', 'name' => 'ตัวชี้วัดที่ 3', 'max_score' => 20]
            ];
        }

        // กรณีสัดส่วนอื่นๆ แบ่ง 2 ส่วนเท่าๆ กัน
        $part1 = (int) ceil($midtermRatio / 2);
        $part2 = $midtermRatio - $part1;
        return [
            ['id' => 'ind_1', 'code' => 'ตชว.1', 'name' => 'ตัวชี้วัดที่ 1', 'max_score' => $part1],
            ['id' => 'ind_2', 'code' => 'ตชว.2', 'name' => 'ตัวชี้วัดที่ 2', 'max_score' => $part2]
        ];
    }

    /**
     * คำนวณระดับผลการเรียน (เกรด 0 - 4) ตามเกณฑ์กระทรวงศึกษาธิการ
     */
    public static function calculateGrade(float $totalScore): array
    {
        $rounded = round($totalScore, 1);
        
        if ($rounded >= 79.5) {
            return ['grade' => '4', 'label' => 'ดีเยี่ยม', 'color' => 'emerald', 'bg' => 'bg-emerald-50 text-emerald-700 border-emerald-300'];
        }
        if ($rounded >= 74.5) {
            return ['grade' => '3.5', 'label' => 'ดีมาก', 'color' => 'teal', 'bg' => 'bg-teal-50 text-teal-700 border-teal-300'];
        }
        if ($rounded >= 69.5) {
            return ['grade' => '3', 'label' => 'ดี', 'color' => 'blue', 'bg' => 'bg-blue-50 text-blue-700 border-blue-300'];
        }
        if ($rounded >= 64.5) {
            return ['grade' => '2.5', 'label' => 'ค่อนข้างดี', 'color' => 'indigo', 'bg' => 'bg-indigo-50 text-indigo-700 border-indigo-300'];
        }
        if ($rounded >= 59.5) {
            return ['grade' => '2', 'label' => 'ปานกลาง', 'color' => 'amber', 'bg' => 'bg-amber-50 text-amber-700 border-amber-300'];
        }
        if ($rounded >= 54.5) {
            return ['grade' => '1.5', 'label' => 'พอใช้', 'color' => 'orange', 'bg' => 'bg-orange-50 text-orange-700 border-orange-300'];
        }
        if ($rounded >= 49.5) {
            return ['grade' => '1', 'label' => 'ผ่านเกณฑ์ขั้นต่ำ', 'color' => 'yellow', 'bg' => 'bg-yellow-50 text-yellow-800 border-yellow-300'];
        }

        return ['grade' => '0', 'label' => 'ไม่ผ่านเกณฑ์', 'color' => 'rose', 'bg' => 'bg-rose-50 text-rose-700 border-rose-300'];
    }

    /**
     * ดึงสรุปสถานะการบันทึกคะแนนของทุกวิชาในห้องเรียนนี้
     */
    public function getAllSummariesForClassroom(string $classroomId, string $academicYear, string $semester): array
    {
        $cursor = $this->collection->find([
            'classroom_id'  => (string) $classroomId,
            'academic_year' => (string) $academicYear,
            'semester'      => (string) $semester
        ]);

        $summaries = [];
        foreach ($cursor as $doc) {
            $item = (array) $doc;
            $subId = (string) ($item['subject_id'] ?? '');
            if (!$subId) continue;

            $scores = isset($item['scores']) && is_iterable($item['scores']) ? iterator_to_array($item['scores']) : [];
            $indicators = isset($item['indicators']) && is_iterable($item['indicators']) ? iterator_to_array($item['indicators']) : [];

            $gradedCount = 0;
            $sumTotal = 0;
            foreach ($scores as $sid => $sc) {
                $scArr = (array) $sc;
                $tot = $scArr['total'] ?? null;
                if ($tot !== null && $tot !== '') {
                    $gradedCount++;
                    $sumTotal += (float) $tot;
                }
            }

            $avg = $gradedCount > 0 ? round($sumTotal / $gradedCount, 1) : 0;
            $summaries[$subId] = [
                'has_data'        => true,
                'indicators_count'=> count($indicators),
                'graded_count'    => $gradedCount,
                'average_score'   => $avg,
                'grade_info'      => self::calculateGrade($avg)
            ];
        }

        return $summaries;
    }
}
