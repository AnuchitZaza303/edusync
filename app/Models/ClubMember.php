<?php
/**
 * EduSync - Model: ClubMember
 * จัดการข้อมูลการเป็นสมาชิกและการลงทะเบียนกิจกรรมชุมนุม/ชมรมของนักเรียน
 * Collection: 'club_members'
 */

namespace App\Models;

use App\Core\Database;
use MongoDB;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use Exception;

class ClubMember
{
    private MongoDB\Collection $collection;

    public function __construct()
    {
        $db = Database::getInstance();
        $this->collection = $db->getCollection('club_members');
        $this->ensureIndexes();
    }

    /**
     * สร้าง Index เพื่อความรวดเร็วในการสืบค้นข้อมูล
     */
    private function ensureIndexes(): void
    {
        try {
            $this->collection->createIndex(['club_id' => 1]);
            $this->collection->createIndex(['student_id' => 1, 'academic_year' => 1]);
        } catch (Exception $e) {
            // Ignore if index already exists
        }
    }

    /**
     * ดึงรายชื่อนักเรียนที่เป็นสมาชิกของชุมนุมนี้
     */
    public function findByClubId(string $clubId): array
    {
        try {
            $cursor = $this->collection->find(
                ['club_id' => $clubId],
                ['sort' => ['level' => 1, 'room' => 1, 'student_code' => 1]]
            );

            $members = [];
            foreach ($cursor as $doc) {
                $members[] = (array) $doc;
            }
            return $members;
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * ตรวจสอบว่านักเรียนคนนี้สังกัดชุมนุมใดในรอบปีการศึกษานี้แล้วหรือยัง
     */
    public function findStudentMembership(string $studentId, string $academicYear): ?array
    {
        try {
            $doc = $this->collection->findOne([
                'student_id'    => $studentId,
                'academic_year' => (string) $academicYear
            ]);
            return $doc ? (array) $doc : null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * เพิ่มนักเรียนรายบุคคลเข้าชุมนุม
     */
    public function addMember(string $clubId, array $studentData, string $academicYear, string $semester = 'all'): bool
    {
        try {
            $studentId = (string) ($studentData['_id'] ?? $studentData['student_id'] ?? '');
            if (empty($studentId)) return false;

            // ตรวจสอบว่านักเรียนสังกัดชุมนุมนี้อยู่แล้วหรือไม่
            $exists = $this->collection->findOne([
                'club_id'       => $clubId,
                'student_id'    => $studentId,
                'academic_year' => (string) $academicYear
            ]);
            if ($exists) {
                return false;
            }

            $prefix = $studentData['prefix'] ?? '';
            $firstName = $studentData['first_name'] ?? '';
            $lastName = $studentData['last_name'] ?? '';
            $fullName = trim("{$prefix} {$firstName} {$lastName}");

            $room = '';
            if (isset($studentData['raw_data']['ห้อง'])) {
                $room = (string) $studentData['raw_data']['ห้อง'];
            } elseif (isset($studentData['room'])) {
                $room = (string) $studentData['room'];
            }

            $doc = [
                'club_id'        => $clubId,
                'student_id'     => $studentId,
                'student_code'   => (string) ($studentData['student_id'] ?? $studentData['code'] ?? ''),
                'student_name'   => $fullName,
                'gender'         => $studentData['gender'] ?? '',
                'level'          => $studentData['class'] ?? $studentData['level'] ?? '',
                'room'           => $room,
                'academic_year'  => (string) $academicYear,
                'semester'       => (string) $semester,
                'enrolled_date'  => new UTCDateTime(),
                'status'         => 'active',
                'created_at'     => new UTCDateTime()
            ];

            $res = $this->collection->insertOne($doc);
            return $res->getInsertedCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * นำรายชื่อนักเรียนเข้าชุมนุมแบบกลุ่ม (Bulk Add)
     */
    public function addMembersBulk(string $clubId, array $studentIds, string $academicYear, string $semester = 'all'): array
    {
        $studentModel = new Student();
        $added = 0;
        $skipped = 0;

        foreach ($studentIds as $id) {
            $student = null;
            try {
                // ค้นหาจาก ObjectId หรือ student_id
                $student = $studentModel->findById($id);
                if (!$student) {
                    $student = $studentModel->findByStudentId($id);
                }
            } catch (Exception $e) {
                // Ignore
            }

            if (!$student) {
                $skipped++;
                continue;
            }

            $ok = $this->addMember($clubId, (array) $student, $academicYear, $semester);
            if ($ok) {
                $added++;
            } else {
                $skipped++;
            }
        }

        return [
            'added'   => $added,
            'skipped' => $skipped
        ];
    }

    /**
     * นำนักเรียนออกจากชุมนุมตาม Membership ID
     */
    public function removeMember(string $membershipId): bool
    {
        try {
            $res = $this->collection->deleteOne(['_id' => new ObjectId($membershipId)]);
            return $res->getDeletedCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * นำนักเรียนออกจากชุมนุมตาม Club ID และ Student ID
     */
    public function removeMemberByStudentAndClub(string $clubId, string $studentId): bool
    {
        try {
            $res = $this->collection->deleteOne([
                'club_id'    => $clubId,
                'student_id' => $studentId
            ]);
            return $res->getDeletedCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * นับจำนวนสมาชิกในชุมนุม
     */
    public function countByClubId(string $clubId): int
    {
        return $this->collection->countDocuments(['club_id' => $clubId]);
    }

    /**
     * ลบสมาชิกทั้งหมดของชุมนุมนี้ (เมื่อลบชุมนุม)
     */
    public function deleteByClubId(string $clubId): int
    {
        $res = $this->collection->deleteMany(['club_id' => $clubId]);
        return $res->getDeletedCount();
    }

    /**
     * ดึงรายชื่อนักเรียนในระดับชั้น/ห้อง พร้อมสถานะว่าสังกัดชุมนุมใดแล้วบ้าง
     */
    public function getStudentsWithEnrollmentStatus(string $level, ?string $room = null, string $academicYear = '2569', ?string $currentClubId = null): array
    {
        $studentModel = new Student();
        
        if (!empty($room)) {
            $students = $studentModel->findByLevelAndRoom($level, $room);
        } else {
            $cursor = Database::getInstance()->getCollection('students')->find([
                'class' => $level,
                '$or' => [
                    ['status' => 'กำลังศึกษา'],
                    ['status' => ['$exists' => false]],
                    ['status' => null]
                ]
            ], ['sort' => ['raw_data.ห้อง' => 1, 'student_id' => 1]]);
            
            $students = [];
            foreach ($cursor as $doc) {
                $students[] = (array) $doc;
            }
        }

        // ดึงข้อมูล membership ของปีนี้ทั้งหมดมา mapping
        $cursorMembers = $this->collection->find(['academic_year' => (string) $academicYear]);
        $membershipMap = [];
        $clubIds = [];
        foreach ($cursorMembers as $m) {
            $mArr = (array) $m;
            $sId = $mArr['student_id'] ?? '';
            $cId = $mArr['club_id'] ?? '';
            $membershipMap[$sId] = $mArr;
            if (!empty($cId)) {
                $clubIds[$cId] = true;
            }
        }

        // ดึงชื่อชุมนุม
        $clubNameMap = [];
        if (!empty($clubIds)) {
            $cCol = Database::getInstance()->getCollection('clubs');
            $cDocs = $cCol->find([]);
            foreach ($cDocs as $cd) {
                $cid = (string) $cd['_id'];
                $clubNameMap[$cid] = $cd['name'] ?? 'ไม่ระบุชื่อชุมนุม';
            }
        }

        $result = [];
        foreach ($students as $st) {
            $sId = (string) ($st['_id'] ?? '');
            $code = (string) ($st['student_id'] ?? '');
            
            // ตรวจสอบว่ามีสังกัดอยู่แล้วหรือไม่
            $memberRecord = $membershipMap[$sId] ?? null;
            $isInClub = ($memberRecord !== null);
            $enrolledClubId = $memberRecord['club_id'] ?? '';
            $enrolledClubName = $clubNameMap[$enrolledClubId] ?? '';
            $isCurrentClub = ($currentClubId !== null && $enrolledClubId === $currentClubId);

            $roomVal = $st['raw_data']['ห้อง'] ?? ($st['room'] ?? '-');
            $prefix = $st['prefix'] ?? '';
            $firstName = $st['first_name'] ?? '';
            $lastName = $st['last_name'] ?? '';

            $result[] = [
                'id'                 => $sId,
                'student_code'       => $code,
                'prefix'             => $prefix,
                'first_name'         => $firstName,
                'last_name'          => $lastName,
                'full_name'          => trim("{$prefix} {$firstName} {$lastName}"),
                'level'              => $st['class'] ?? $level,
                'room'               => $roomVal,
                'gender'             => $st['gender'] ?? '',
                'is_enrolled'        => $isInClub,
                'is_current_club'    => $isCurrentClub,
                'enrolled_club_id'   => $enrolledClubId,
                'enrolled_club_name' => $enrolledClubName,
            ];
        }

        return $result;
    }
}
