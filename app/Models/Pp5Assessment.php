<?php
/**
 * EduSync - Model: Pp5Assessment
 * จัดการบันทึกผลการประเมินคุณลักษณะอันพึงประสงค์ (เอกสาร ปพ.5)
 * สำหรับครูประจำชั้นบันทึกคะแนนและสรุปผลการประเมินนักเรียนในห้องเรียน
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Exception;

class Pp5Assessment
{
    private MongoDB\Collection $collection;

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('pp5_assessments');
        $this->ensureIndexes();
    }

    private function ensureIndexes(): void
    {
        try {
            $this->collection->createIndex([
                'student_id'    => 1,
                'academic_year' => 1,
                'semester'      => 1
            ], ['unique' => true]);

            $this->collection->createIndex([
                'class'         => 1,
                'room'          => 1,
                'academic_year' => 1,
                'semester'      => 1
            ]);
        } catch (Exception $e) {
            // Ignore if index already exists
        }
    }

    /**
     * ดึงผลการประเมินทั้งหมดของห้องเรียนในปีการศึกษาและภาคเรียนที่กำหนด
     * ส่งคืน Array ที่มี key เป็น student_id เพื่อให้ View เข้าถึงได้ทันที O(1)
     */
    public function findByClassroom(string $class, string $room, string $academicYear, string $semester = '1'): array
    {
        $filter = [
            'class'         => (string) $class,
            'academic_year' => (string) $academicYear,
            'semester'      => (string) $semester
        ];

        if (!empty($room)) {
            $filter['room'] = (string) $room;
        }

        $cursor = $this->collection->find($filter);
        $assessments = [];

        foreach ($cursor as $doc) {
            $item = (array) $doc;
            $sid = (string) ($item['student_id'] ?? '');
            if (!empty($sid)) {
                // แปลง BSON Document/Array เป็น PHP array ปกติ
                if (isset($item['scores']) && is_iterable($item['scores'])) {
                    $item['scores'] = iterator_to_array($item['scores']);
                }
                if (isset($item['detailed_scores']) && is_iterable($item['detailed_scores'])) {
                    $item['detailed_scores'] = iterator_to_array($item['detailed_scores']);
                }
                $assessments[$sid] = $item;
            }
        }

        return $assessments;
    }

    /**
     * บันทึกหรืออัปเดตผลการประเมินรายบุคคล (Upsert)
     */
    public function saveAssessment(array $data): bool
    {
        try {
            $studentId = (string) ($data['student_id'] ?? '');
            $year = (string) ($data['academic_year'] ?? '2569');
            $semester = (string) ($data['semester'] ?? '1');

            if (empty($studentId)) return false;

            // คำนวณคะแนนเฉลี่ยและระดับคุณภาพ
            $scores = $data['scores'] ?? [];
            if (is_iterable($scores)) $scores = iterator_to_array($scores);

            $validScores = [];
            for ($i = 1; $i <= 8; $i++) {
                $key = "char_{$i}";
                if (isset($scores[$key]) && is_numeric($scores[$key])) {
                    $val = max(0, min(3, (int) $scores[$key]));
                    $validScores[$key] = $val;
                } else {
                    $validScores[$key] = 3; // ค่าเริ่มต้น 3 (ดีเยี่ยม)
                }
            }

            $sum = array_sum($validScores);
            $avg = count($validScores) > 0 ? round($sum / count($validScores), 2) : 0;
            $eval = CharacteristicIndicator::evaluateQuality($avg);

            $doc = [
                'student_id'        => $studentId,
                'student_code'      => (string) ($data['student_code'] ?? ''),
                'student_name'      => (string) ($data['student_name'] ?? ''),
                'class'             => (string) ($data['class'] ?? ''),
                'room'              => (string) ($data['room'] ?? ''),
                'classroom_id'      => (string) ($data['classroom_id'] ?? ''),
                'academic_year'     => $year,
                'semester'          => $semester,
                'scores'            => $validScores,
                'detailed_scores'   => $data['detailed_scores'] ?? [],
                'average_score'     => $avg,
                'quality_level'     => $eval['label'],
                'quality_grade'     => $eval['level'],
                'evaluation_result' => $eval['evaluation_result'],
                'notes'             => (string) ($data['notes'] ?? ''),
                'assessed_by'       => (string) ($data['assessed_by'] ?? ''),
                'assessed_name'     => (string) ($data['assessed_name'] ?? ''),
                'updated_at'        => new UTCDateTime()
            ];

            $this->collection->updateOne(
                [
                    'student_id'    => $studentId,
                    'academic_year' => $year,
                    'semester'      => $semester
                ],
                [
                    '$set'         => $doc,
                    '$setOnInsert' => ['created_at' => new UTCDateTime()]
                ],
                ['upsert' => true]
            );

            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * บันทึกผลการประเมินแบบกลุ่มทั้งห้องเรียน (Batch Save)
     */
    public function saveBatch(array $records, string $class, string $room, string $academicYear, string $semester, array $assessor = []): array
    {
        $savedCount = 0;
        $failedCount = 0;

        foreach ($records as $r) {
            $r['class'] = $class;
            $r['room'] = $room;
            $r['academic_year'] = $academicYear;
            $r['semester'] = $semester;
            $r['assessed_by'] = $assessor['id'] ?? '';
            $r['assessed_name'] = $assessor['name'] ?? '';

            if ($this->saveAssessment($r)) {
                $savedCount++;
            } else {
                $failedCount++;
            }
        }

        return [
            'saved'  => $savedCount,
            'failed' => $failedCount
        ];
    }

    /**
     * สรุปสถิติผลการประเมิน ปพ.5 ของห้องเรียน
     */
    public function getSummary(string $class, string $room, string $academicYear, string $semester): array
    {
        $assessments = $this->findByClassroom($class, $room, $academicYear, $semester);
        $totalAssessed = count($assessments);

        $counts = [
            'level_3' => 0, // ดีเยี่ยม
            'level_2' => 0, // ดี
            'level_1' => 0, // ผ่าน
            'level_0' => 0, // ไม่ผ่าน
            'pass'    => 0,
            'fail'    => 0,
        ];

        $charTotals = [
            'char_1' => 0, 'char_2' => 0, 'char_3' => 0, 'char_4' => 0,
            'char_5' => 0, 'char_6' => 0, 'char_7' => 0, 'char_8' => 0
        ];

        foreach ($assessments as $a) {
            $grade = (int) ($a['quality_grade'] ?? 0);
            $key = "level_{$grade}";
            if (isset($counts[$key])) {
                $counts[$key]++;
            }

            if (($a['evaluation_result'] ?? '') === 'ผ่าน') {
                $counts['pass']++;
            } else {
                $counts['fail']++;
            }

            $scores = $a['scores'] ?? [];
            foreach ($charTotals as $ck => $cv) {
                if (isset($scores[$ck])) {
                    $charTotals[$ck] += (int) $scores[$ck];
                }
            }
        }

        // คำนวณร้อยละ
        $percentages = [];
        foreach (['level_3', 'level_2', 'level_1', 'level_0', 'pass', 'fail'] as $k) {
            $percentages[$k] = $totalAssessed > 0 ? round(($counts[$k] / $totalAssessed) * 100, 1) : 0;
        }

        // ค่าเฉลี่ยรายข้อ
        $charAverages = [];
        foreach ($charTotals as $ck => $tot) {
            $charAverages[$ck] = $totalAssessed > 0 ? round($tot / $totalAssessed, 2) : 0;
        }

        return [
            'total_assessed' => $totalAssessed,
            'counts'         => $counts,
            'percentages'    => $percentages,
            'char_averages'  => $charAverages
        ];
    }
}
