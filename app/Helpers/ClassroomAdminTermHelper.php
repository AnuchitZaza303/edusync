<?php
/**
 * EduSync - Helper: ClassroomAdminTermHelper
 * จัดการการเลือกภาคเรียน/ปีการศึกษา โหมดอ่านอย่างเดียวสำหรับภาคเรียนย้อนหลัง
 * การตรวจสอบสิทธิ์ห้องเรียน ความถูกต้องของข้อมูล (Validation/Sanitization) และ CSRF
 */

namespace App\Helpers;

use App\Models\AcademicYear;

class ClassroomAdminTermHelper
{
    /**
     * ตรวจสอบรูปแบบปี-เดือน (YYYY-MM) ที่ถูกต้องตามปฏิทิน
     */
    public static function isValidYearMonth(?string $yearMonth): bool
    {
        if (!is_string($yearMonth) || !preg_match('/^(\d{4})-(\d{2})$/', $yearMonth, $m)) {
            return false;
        }
        $year = (int)$m[1];
        $month = (int)$m[2];
        return $year >= 1900 && $year <= 2100 && $month >= 1 && $month <= 12;
    }

    /**
     * ตรวจสอบรูปแบบวันที่ (YYYY-MM-DD) ที่ถูกต้องตามปฏิทิน
     */
    public static function isValidDate(?string $date): bool
    {
        if (!is_string($date) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
            return false;
        }
        $year = (int)$m[1];
        $month = (int)$m[2];
        $day = (int)$m[3];
        return $year >= 1900 && $year <= 2100 && checkdate($month, $day, $year);
    }

    /**
     * ตรวจสอบสิทธิ์ผู้ใช้ว่าสามารถเข้าถึงห้องเรียนนี้ได้หรือไม่ (Admin หรือ ครูประจำชั้นห้องนั้น)
     */
    public static function canAccessClassroom(?array $classroom, array $user): bool
    {
        if (!$classroom) {
            return false;
        }
        if (($user['role'] ?? '') === 'admin') {
            return true;
        }
        $userId = (string)($user['id'] ?? '');
        if ($userId === '') {
            return false;
        }
        $t1 = (string)($classroom['teacher_id'] ?? '');
        $t2 = (string)($classroom['teacher_id_2'] ?? '');
        return $t1 === $userId || $t2 === $userId;
    }

    /**
     * สร้างหรือดึง CSRF Token ประจำ Session
     */
    public static function getCsrfToken(): string
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }
            return $_SESSION['csrf_token'];
        }
        return '';
    }

    /**
     * ตรวจสอบ CSRF Token สำหรับคำขอ POST
     */
    public static function verifyCsrfToken(?string $token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (!is_string($sessionToken) || $sessionToken === '') {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }

    /**
     * ทำความสะอาดข้อมูลบันทึกตารางรายเดือน (เช็คชื่อ, ดื่มนม, อาหารกลางวัน, แปรงฟัน)
     */
    public static function sanitizeMonthlyGridRecords(array $records, array $allowedValues): array
    {
        $allowedMap = array_fill_keys($allowedValues, true);
        $clean = [];
        foreach ($records as $studentId => $days) {
            $sid = trim((string)$studentId);
            if ($sid === '' || !preg_match('/^[a-fA-F0-9]{24}$/', $sid) || !is_array($days)) {
                continue;
            }
            $cleanDays = [];
            foreach ($days as $day => $val) {
                $dayInt = (int)$day;
                if ($dayInt < 1 || $dayInt > 31) {
                    continue;
                }
                $valStr = is_scalar($val) ? (string)$val : '';
                if (isset($allowedMap[$valStr])) {
                    $cleanDays[$dayInt] = $valStr;
                }
            }
            $clean[$sid] = $cleanDays;
        }
        return $clean;
    }

    /**
     * ทำความสะอาดข้อมูลบันทึกการออมเงินรายเดือน
     */
    public static function sanitizeSavingsRecords(array $records): array
    {
        $clean = [];
        foreach ($records as $studentId => $days) {
            $sid = trim((string)$studentId);
            if ($sid === '' || !preg_match('/^[a-fA-F0-9]{24}$/', $sid) || !is_array($days)) {
                continue;
            }
            $cleanRow = [];
            foreach ($days as $key => $val) {
                if ((string)$key === 'remark') {
                    $remark = is_scalar($val) ? trim((string)$val) : '';
                    $cleanRow['remark'] = mb_substr($remark, 0, 200, 'UTF-8');
                    continue;
                }
                $dayInt = (int)$key;
                if ($dayInt < 1 || $dayInt > 31) {
                    continue;
                }
                $digits = is_scalar($val) ? preg_replace('/[^0-9]/', '', (string)$val) : '';
                if ($digits === '') {
                    $digits = '0';
                }
                $num = min((int)$digits, 1000000);
                $cleanRow[$dayInt] = (string)$num;
            }
            $clean[$sid] = $cleanRow;
        }
        return $clean;
    }

    /**
     * ทำความสะอาดข้อมูลน้ำหนักและส่วนสูงรายเดือน
     */
    public static function sanitizeGrowthRecords(array $records): array
    {
        $allowedWfa = ['', 'น้ำหนักมาก', 'น้ำหนักค่อนข้างมาก', 'น้ำหนักตามเกณฑ์', 'น้ำหนักค่อนข้างน้อย', 'น้ำหนักน้อย'];
        $allowedHfa = ['', 'สูง', 'ค่อนข้างสูง', 'สูงตามเกณฑ์', 'ค่อนข้างเตี้ย', 'เตี้ย'];
        $allowedWfh = ['', 'อ้วน', 'เริ่มอ้วน', 'ท้วม', 'สมส่วน', 'ค่อนข้างผอม', 'ผอม'];

        $clean = [];
        foreach ($records as $item) {
            if (!is_array($item)) {
                continue;
            }
            $sid = trim((string)($item['student_id'] ?? ''));
            if ($sid === '' || !preg_match('/^[a-fA-F0-9]{24}$/', $sid)) {
                continue;
            }

            $weightRaw = is_scalar($item['weight'] ?? '') ? trim((string)$item['weight']) : '';
            $heightRaw = is_scalar($item['height'] ?? '') ? trim((string)$item['height']) : '';
            $weight = ($weightRaw !== '' && is_numeric($weightRaw) && (float)$weightRaw >= 0 && (float)$weightRaw <= 300) ? $weightRaw : '';
            $height = ($heightRaw !== '' && is_numeric($heightRaw) && (float)$heightRaw >= 0 && (float)$heightRaw <= 250) ? $heightRaw : '';

            $wfa = is_scalar($item['weight_criteria'] ?? '') ? (string)$item['weight_criteria'] : '';
            $hfa = is_scalar($item['height_criteria'] ?? '') ? (string)$item['height_criteria'] : '';
            $wfh = is_scalar($item['wfh_criteria'] ?? '') ? (string)$item['wfh_criteria'] : '';
            $remarks = is_scalar($item['remarks'] ?? '') ? mb_substr(trim((string)$item['remarks']), 0, 200, 'UTF-8') : '';

            $ageY = is_scalar($item['age_years'] ?? '-') ? (string)$item['age_years'] : '-';
            $ageM = is_scalar($item['age_months'] ?? '-') ? (string)$item['age_months'] : '-';

            $clean[] = [
                'student_id'      => $sid,
                'age_years'       => ($ageY === '-' || ctype_digit($ageY)) ? $ageY : '-',
                'age_months'      => ($ageM === '-' || ctype_digit($ageM)) ? $ageM : '-',
                'weight'          => $weight,
                'height'          => $height,
                'weight_criteria' => in_array($wfa, $allowedWfa, true) ? $wfa : '',
                'height_criteria' => in_array($hfa, $allowedHfa, true) ? $hfa : '',
                'wfh_criteria'    => in_array($wfh, $allowedWfh, true) ? $wfh : '',
                'remarks'         => $remarks,
            ];
        }
        return $clean;
    }

    /**
     * ตรวจสอบว่าเดือน (YYYY-MM) ซ้อนทับกับช่วงวันเปิด-ปิดภาคเรียนหรือไม่
     */
    public static function monthOverlapsTerm(string $yearMonth, ?array $term): bool
    {
        if (!$term || !self::isValidYearMonth($yearMonth)) {
            return false;
        }
        $start = trim((string)($term['start_date'] ?? ''));
        $end = trim((string)($term['end_date'] ?? ''));
        if ($start === '' && $end === '') {
            return true;
        }

        $monthStart = $yearMonth . '-01';
        $ts = strtotime($monthStart);
        if ($ts === false) {
            return false;
        }
        $monthEnd = date('Y-m-t', $ts);

        if ($start !== '' && self::isValidDate($start) && $monthEnd < $start) {
            return false;
        }
        if ($end !== '' && self::isValidDate($end) && $monthStart > $end) {
            return false;
        }
        return true;
    }

    /**
     * ตรวจสอบว่าวันที่ (YYYY-MM-DD) อยู่ในช่วงวันเปิด-ปิดภาคเรียนหรือไม่
     */
    public static function dateInTerm(string $date, ?array $term): bool
    {
        if (!$term || !self::isValidDate($date)) {
            return false;
        }
        $start = trim((string)($term['start_date'] ?? ''));
        $end = trim((string)($term['end_date'] ?? ''));
        if ($start === '' && $end === '') {
            return true;
        }
        if ($start !== '' && self::isValidDate($start) && $date < $start) {
            return false;
        }
        if ($end !== '' && self::isValidDate($end) && $date > $end) {
            return false;
        }
        return true;
    }

    /**
     * หาค่าวันที่เริ่มต้นที่เหมาะสมสำหรับภาคเรียนที่เลือก
     */
    public static function getDefaultDateForTerm(?array $term): string
    {
        $today = date('Y-m-d');
        if (!$term) {
            return $today;
        }

        $start = trim((string)($term['start_date'] ?? ''));
        $end = trim((string)($term['end_date'] ?? ''));
        if ($start !== '' && !self::isValidDate($start)) {
            $start = '';
        }
        if ($end !== '' && !self::isValidDate($end)) {
            $end = '';
        }

        if ($start === '' && $end === '') {
            return $today;
        }

        if (($start === '' || $today >= $start) && ($end === '' || $today <= $end)) {
            return $today;
        }

        if ($end !== '' && $today > $end) {
            $dt = new \DateTime($end);
            for ($i = 0; $i < 3; $i++) {
                $dow = (int)$dt->format('N');
                if ($dow < 6) {
                    break;
                }
                $dt->modify('-1 day');
            }
            $candidate = $dt->format('Y-m-d');
            if ($start !== '' && $candidate < $start) {
                return $end;
            }
            return $candidate;
        }

        if ($start !== '' && $today < $start) {
            $dt = new \DateTime($start);
            for ($i = 0; $i < 3; $i++) {
                $dow = (int)$dt->format('N');
                if ($dow < 6) {
                    break;
                }
                $dt->modify('+1 day');
            }
            $candidate = $dt->format('Y-m-d');
            if ($end !== '' && $candidate > $end) {
                return $start;
            }
            return $candidate;
        }

        return $today;
    }

    /**
     * คำนวณรายการเดือน (YYYY-MM) ทั้งหมดที่อยู่ในภาคเรียนที่เลือก (สำหรับหน้ารายงาน PDF)
     */
    public static function getTermMonths(?array $term): array
    {
        $months = [];
        if ($term) {
            $start = trim((string)($term['start_date'] ?? ''));
            $end = trim((string)($term['end_date'] ?? ''));
            if (self::isValidDate($start) && self::isValidDate($end) && $start <= $end) {
                $cursor = new \DateTime(substr($start, 0, 7) . '-01');
                $endMonth = new \DateTime(substr($end, 0, 7) . '-01');
                $guard = 0;
                while ($cursor <= $endMonth && $guard < 24) {
                    $months[] = $cursor->format('Y-m');
                    $cursor->modify('+1 month');
                    $guard++;
                }
            }
        }

        if (empty($months)) {
            for ($i = 0; $i < 12; $i++) {
                $months[] = date('Y-m', strtotime("-$i months"));
            }
            $months = array_reverse($months);
        }

        return $months;
    }

    /**
     * เลือกภาคเรียนสำหรับแสดงหน้าหลัก (index)
     */
    public static function resolveSelectedTerm(AcademicYear $academicYearModel, ?string $termId = null): array
    {
        $academicYears = $academicYearModel->findAll();
        $currentTerm = $academicYearModel->getCurrent();
        $currentTermId = $currentTerm ? (string)$currentTerm['_id'] : '';

        $selectedTerm = null;
        $requestedTermId = trim((string)($termId ?? ''));

        if ($requestedTermId !== '') {
            foreach ($academicYears as $ay) {
                if ((string)$ay['_id'] === $requestedTermId) {
                    $selectedTerm = $ay;
                    break;
                }
            }
        }

        if (!$selectedTerm) {
            $selectedTerm = $currentTerm ?: ($academicYears[0] ?? null);
        }

        $selectedTermId = $selectedTerm ? (string)$selectedTerm['_id'] : '';
        $isCurrentTerm = ($selectedTermId !== '' && $selectedTermId === $currentTermId);
        $isReadOnlyTerm = !$isCurrentTerm;

        $defaultDate = self::getDefaultDateForTerm($selectedTerm);
        $defaultMonth = substr($defaultDate, 0, 7);

        return [
            'academicYears'  => $academicYears,
            'currentTerm'    => $currentTerm,
            'selectedTerm'   => $selectedTerm,
            'selectedTermId' => $selectedTermId,
            'currentTermId'  => $currentTermId,
            'isCurrentTerm'  => $isCurrentTerm,
            'isReadOnlyTerm' => $isReadOnlyTerm,
            'defaultDate'    => $defaultDate,
            'defaultMonth'   => $defaultMonth,
        ];
    }

    /**
     * ระบุภาคเรียนที่ควรใช้สำหรับคำขอรายเดือน (loadMonth / print / exportPdf)
     */
    public static function resolveForMonth(AcademicYear $academicYearModel, ?string $termId, string $yearMonth): array
    {
        $academicYears = $academicYearModel->findAll();
        $currentTerm = $academicYearModel->getCurrent();
        $currentTermId = $currentTerm ? (string)$currentTerm['_id'] : '';
        $requestedTermId = trim((string)($termId ?? ''));

        $explicitTerm = null;
        if ($requestedTermId !== '') {
            foreach ($academicYears as $ay) {
                if ((string)$ay['_id'] === $requestedTermId) {
                    $explicitTerm = $ay;
                    break;
                }
            }
        }

        if ($explicitTerm && (string)$explicitTerm['_id'] !== $currentTermId) {
            return self::formatResolvedTerm($explicitTerm, $currentTerm, false);
        }

        if ($currentTerm) {
            if (self::monthOverlapsTerm($yearMonth, $currentTerm)) {
                return self::formatResolvedTerm($currentTerm, $currentTerm, false);
            }

            foreach ($academicYears as $ay) {
                if ((string)$ay['_id'] === $currentTermId) {
                    continue;
                }
                if (self::monthOverlapsTerm($yearMonth, $ay)) {
                    return self::formatResolvedTerm($ay, $currentTerm, true);
                }
            }

            return self::formatResolvedTerm($currentTerm, $currentTerm, false);
        }

        if (!empty($academicYears)) {
            return self::formatResolvedTerm($academicYears[0], null, false);
        }

        return [
            'term'            => null,
            'term_id'         => '',
            'academic_year'   => '',
            'semester'        => '',
            'term_start_date' => null,
            'term_end_date'   => null,
            'is_current_term' => false,
            'is_readonly'     => true,
            'auto_switched'   => false,
        ];
    }

    /**
     * ระบุภาคเรียนที่ควรใช้สำหรับคำขอรายวัน (DailyRecordController::loadDate)
     */
    public static function resolveForDate(AcademicYear $academicYearModel, ?string $termId, string $date): array
    {
        $academicYears = $academicYearModel->findAll();
        $currentTerm = $academicYearModel->getCurrent();
        $currentTermId = $currentTerm ? (string)$currentTerm['_id'] : '';
        $requestedTermId = trim((string)($termId ?? ''));

        $explicitTerm = null;
        if ($requestedTermId !== '') {
            foreach ($academicYears as $ay) {
                if ((string)$ay['_id'] === $requestedTermId) {
                    $explicitTerm = $ay;
                    break;
                }
            }
        }

        if ($explicitTerm && (string)$explicitTerm['_id'] !== $currentTermId) {
            return self::formatResolvedTerm($explicitTerm, $currentTerm, false);
        }

        if ($currentTerm) {
            if (self::dateInTerm($date, $currentTerm)) {
                return self::formatResolvedTerm($currentTerm, $currentTerm, false);
            }

            foreach ($academicYears as $ay) {
                if ((string)$ay['_id'] === $currentTermId) {
                    continue;
                }
                if (self::dateInTerm($date, $ay)) {
                    return self::formatResolvedTerm($ay, $currentTerm, true);
                }
            }

            return self::formatResolvedTerm($currentTerm, $currentTerm, false);
        }

        if (!empty($academicYears)) {
            return self::formatResolvedTerm($academicYears[0], null, false);
        }

        return [
            'term'            => null,
            'term_id'         => '',
            'academic_year'   => '',
            'semester'        => '',
            'term_start_date' => null,
            'term_end_date'   => null,
            'is_current_term' => false,
            'is_readonly'     => true,
            'auto_switched'   => false,
        ];
    }

    /**
     * ตรวจสอบสิทธิ์การแก้ไข/บันทึกฝั่งเซิร์ฟเวอร์ (ห้ามแก้ไขภาคเรียนย้อนหลังเด็ดขาด)
     */
    public static function validateWriteAccess(
        AcademicYear $academicYearModel,
        ?string $termId = null,
        ?string $date = null,
        ?string $yearMonth = null
    ): array {
        $currentTerm = $academicYearModel->getCurrent();
        if (!$currentTerm) {
            return [
                'allowed' => false,
                'message' => 'ไม่มีการตั้งค่าปีการศึกษาปัจจุบัน',
                'term'    => null,
            ];
        }

        $currentTermId = (string)$currentTerm['_id'];
        $requestedTermId = trim((string)($termId ?? ''));

        if ($requestedTermId !== '' && $requestedTermId !== $currentTermId) {
            return [
                'allowed' => false,
                'message' => 'ไม่สามารถแก้ไขหรือบันทึกข้อมูลของภาคเรียนย้อนหลังได้ (ดูข้อมูลได้อย่างเดียว)',
                'term'    => $currentTerm,
            ];
        }

        if ($date !== null && $date !== '' && !self::dateInTerm($date, $currentTerm)) {
            return [
                'allowed' => false,
                'message' => 'ไม่สามารถบันทึกข้อมูลนอกช่วงภาคเรียนปัจจุบันได้ (ดูข้อมูลได้อย่างเดียว)',
                'term'    => $currentTerm,
            ];
        }

        if ($yearMonth !== null && $yearMonth !== '' && !self::monthOverlapsTerm($yearMonth, $currentTerm)) {
            return [
                'allowed' => false,
                'message' => 'ไม่สามารถบันทึกข้อมูลของเดือนที่อยู่นอกภาคเรียนปัจจุบันได้ (ดูข้อมูลได้อย่างเดียว)',
                'term'    => $currentTerm,
            ];
        }

        return [
            'allowed' => true,
            'message' => '',
            'term'    => $currentTerm,
        ];
    }

    /**
     * รวมรายชื่อนักเรียนในห้องเรียนกับนักเรียนที่เคยถูกบันทึกในภาคเรียนย้อนหลัง
     */
    public static function resolveStudentsForClassroom(
        array $allStudents,
        array $classroom,
        array $recordedStudentIds = [],
        bool $isReadOnly = false
    ): array {
        $byId = [];
        $currentRoomStudents = [];
        $currentRoomIds = [];

        foreach ($allStudents as $s) {
            $id = (string)$s['_id'];
            $byId[$id] = $s;

            $class = $s['class'] ?? '';
            $room = $s['raw_data']['ห้อง'] ?? '';
            $status = $s['status'] ?? 'กำลังศึกษา';

            if ($status === 'กำลังศึกษา' && $class === ($classroom['level'] ?? '') && $room === ($classroom['room'] ?? '')) {
                $currentRoomStudents[] = $s;
                $currentRoomIds[$id] = true;
            }
        }

        if (!$isReadOnly || empty($recordedStudentIds)) {
            return $currentRoomStudents;
        }

        $validRecordedIds = [];
        $hasOverlapWithCurrentRoom = false;
        foreach ($recordedStudentIds as $sid) {
            $sidStr = (string)$sid;
            if (isset($byId[$sidStr])) {
                $validRecordedIds[$sidStr] = true;
                if (isset($currentRoomIds[$sidStr])) {
                    $hasOverlapWithCurrentRoom = true;
                }
            }
        }

        if (empty($validRecordedIds)) {
            return $currentRoomStudents;
        }

        if (!$hasOverlapWithCurrentRoom) {
            $historical = [];
            foreach (array_keys($validRecordedIds) as $sidStr) {
                $historical[] = $byId[$sidStr];
            }
            return $historical;
        }

        $merged = $currentRoomStudents;
        foreach (array_keys($validRecordedIds) as $sidStr) {
            if (!isset($currentRoomIds[$sidStr])) {
                $merged[] = $byId[$sidStr];
            }
        }
        return $merged;
    }

    private static function formatResolvedTerm(array $term, ?array $currentTerm, bool $autoSwitched): array
    {
        $termId = (string)$term['_id'];
        $currentTermId = $currentTerm ? (string)$currentTerm['_id'] : '';
        $isCurrent = ($termId !== '' && $termId === $currentTermId);

        return [
            'term'            => $term,
            'term_id'         => $termId,
            'academic_year'   => (string)($term['year'] ?? ''),
            'semester'        => (string)($term['semester'] ?? ''),
            'term_start_date' => $term['start_date'] ?? null,
            'term_end_date'   => $term['end_date'] ?? null,
            'is_current_term' => $isCurrent,
            'is_readonly'     => !$isCurrent,
            'auto_switched'   => $autoSwitched,
        ];
    }
}
