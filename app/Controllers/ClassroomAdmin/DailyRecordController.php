<?php
/**
 * EduSync - Controller: DailyRecordController
 * จัดการระบบบันทึกกิจกรรมประจำวัน (แบบรวม)
 */

namespace App\Controllers\ClassroomAdmin;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Milk;
use App\Models\Lunch;
use App\Models\Toothbrush;
use App\Models\Savings;
use App\Models\Growth;
use App\Models\AcademicYear;
use App\Models\SystemSetting;
use App\Models\CustomHoliday;
use App\Models\User;
use App\Helpers\ThaiHolidayHelper;
use App\Helpers\ClassroomAdminTermHelper;
use App\Middleware\Auth;


class DailyRecordController
{
    private Classroom $classroomModel;
    private Student $studentModel;
    private AcademicYear $academicYearModel;
    private Attendance $attendanceModel;
    private Milk $milkModel;
    private Lunch $lunchModel;
    private Toothbrush $toothbrushModel;
    private Savings $savingsModel;
    private CustomHoliday $customHolidayModel;

    public function __construct()
    {
        $this->classroomModel = new Classroom();
        $this->studentModel = new Student();
        $this->academicYearModel = new AcademicYear();
        $this->attendanceModel = new Attendance();
        $this->milkModel = new Milk();
        $this->lunchModel = new Lunch();
        $this->toothbrushModel = new Toothbrush();
        $this->savingsModel = new Savings();
        $this->customHolidayModel = new CustomHoliday();
    }

    /**
     * หน้าหลัก บันทึกกิจกรรมรวมรายวัน
     */
    public function index()
    {
        Auth::requireApproved();
        $user = Auth::user();
        $userId = (string) $user['id'];

        $classrooms = Auth::isAdmin() ? $this->classroomModel->findAll() : $this->classroomModel->findByTeacher($userId);
        $termContext = ClassroomAdminTermHelper::resolveSelectedTerm($this->academicYearModel, $_GET['term_id'] ?? null);
        $academicYears  = $termContext['academicYears'];
        $currentTerm    = $termContext['currentTerm'];
        $selectedTerm   = $termContext['selectedTerm'];
        $selectedTermId = $termContext['selectedTermId'];
        $currentTermId  = $termContext['currentTermId'];
        $isCurrentTerm  = $termContext['isCurrentTerm'];
        $isReadOnlyTerm = $termContext['isReadOnlyTerm'];
        $defaultDate    = $termContext['defaultDate'];
        $defaultMonth   = $termContext['defaultMonth'];
        
        $activeTab = 'daily_record';
        $pageTitle = 'บันทึกกิจกรรมประจำวัน (รวม) - ธุรการชั้นเรียน';
        $content = BASE_PATH . '/views/classroom_admin/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * โหลดข้อมูลประจำวัน (AJAX)
     */
    public function loadDate()
    {
        Auth::requireApproved();
        header('Content-Type: application/json; charset=utf-8');

        $classroomId = trim((string)($_GET['classroom_id'] ?? ''));
        $date = trim((string)($_GET['date'] ?? date('Y-m-d'))); // format YYYY-MM-DD
        $termId = $_GET['term_id'] ?? null;

        if (!$classroomId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing classroom_id']);
            exit;
        }

        if (!ClassroomAdminTermHelper::isValidDate($date)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'รูปแบบวันที่ไม่ถูกต้อง']);
            exit;
        }

        $classroom = $this->classroomModel->findById($classroomId);
        if (!$classroom) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Classroom not found']);
            exit;
        }

        if (!ClassroomAdminTermHelper::canAccessClassroom($classroom, Auth::user())) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าถึงข้อมูลห้องเรียนนี้']);
            exit;
        }

        $resolved = ClassroomAdminTermHelper::resolveForDate($this->academicYearModel, $termId, $date);
        $activeTerm = $resolved['term'];
        if (!$activeTerm) {
            echo json_encode(['success' => false, 'message' => 'ไม่มีการตั้งค่าปีการศึกษา']);
            exit;
        }

        $academicYear = $resolved['academic_year'];
        $semester = $resolved['semester'];
        $isReadOnly = $resolved['is_readonly'];

        $parts = explode('-', $date);
        $year = (int)$parts[0];
        $monthStr = $parts[0] . '-' . $parts[1]; // YYYY-MM
        $day = (int)$parts[2];
        $monthInt = (int)$parts[1];

        $attRecord = $this->attendanceModel->findMonthlyRecord($classroomId, $academicYear, $semester, $monthStr);
        $milkRecord = $this->milkModel->findMonthlyRecord($classroomId, $academicYear, $semester, $monthStr);
        $lunchRecord = $this->lunchModel->findMonthlyRecord($classroomId, $academicYear, $semester, $monthStr);
        $tbRecord = $this->toothbrushModel->findMonthlyRecord($classroomId, $academicYear, $semester, $monthStr);
        $savingsRecord = $this->savingsModel->findMonthlyRecord($classroomId, $academicYear, $semester, $monthStr);

        $attData = $attRecord ? (array)$attRecord['records'] : [];
        $milkData = $milkRecord ? (array)$milkRecord['records'] : [];
        $lunchData = $lunchRecord ? (array)$lunchRecord['records'] : [];
        $tbData = $tbRecord ? (array)$tbRecord['records'] : [];
        $savingsData = $savingsRecord ? (array)$savingsRecord['records'] : [];

        $recordedStudentIds = array_unique(array_merge(
            array_keys($attData),
            array_keys($milkData),
            array_keys($lunchData),
            array_keys($tbData),
            array_keys($savingsData)
        ));

        // ดึงเด็กในห้อง (รองรับรายชื่อย้อนหลังหากเป็นภาคเรียนเก่า)
        $allStudents = $this->studentModel->findAll();
        $resolvedStudents = ClassroomAdminTermHelper::resolveStudentsForClassroom($allStudents, $classroom, $recordedStudentIds, $isReadOnly);
        $studentsInRoom = [];
        foreach ($resolvedStudents as $s) {
            $studentsInRoom[] = [
                'id' => (string) $s['_id'],
                'student_id' => $s['student_id'] ?? '-',
                'full_name' => ($s['prefix'] ?? '') . ($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')
            ];
        }

        $dailyData = [];
        foreach ($studentsInRoom as $student) {
            $sId = $student['id'];
            $dailyData[$sId] = [
                'attendance' => $attData[$sId][$day] ?? '',
                'milk' => $milkData[$sId][$day] ?? '',
                'lunch' => $lunchData[$sId][$day] ?? '',
                'toothbrush' => $tbData[$sId][$day] ?? '',
                'savings' => $savingsData[$sId][$day] ?? ''
            ];
        }

        // เช็ควันหยุด
        $customHolidays = $this->customHolidayModel->getHolidays($year, $monthInt);
        $holidays = ThaiHolidayHelper::getHolidaysForMonth($year, $monthInt, $customHolidays);
        
        $isHoliday = false;
        $holidayName = '';
        if (isset($holidays[$day])) {
            $isHoliday = true;
            $holidayName = $holidays[$day];
        }
        $dayOfWeek = (new \DateTime($date))->format('N'); // 1 (Mon) - 7 (Sun)
        if ($dayOfWeek == 6 || $dayOfWeek == 7) {
            $isHoliday = true;
            $holidayName = 'วันหยุดสุดสัปดาห์';
        }
        
        $termStartDate = $activeTerm['start_date'] ?? null;
        $termEndDate = $activeTerm['end_date'] ?? null;
        if ($termStartDate && $date < $termStartDate) {
            $isHoliday = true;
            $holidayName = 'ปิดภาคเรียน (ก่อนเปิดเทอม)';
        } elseif ($termEndDate && $date > $termEndDate) {
            $isHoliday = true;
            $holidayName = 'ปิดภาคเรียน';
        }

        echo json_encode([
            'success' => true,
            'students' => $studentsInRoom,
            'daily_data' => $dailyData,
            'is_holiday' => $isHoliday,
            'holiday_name' => $holidayName,
            'is_readonly' => $isReadOnly,
            'is_current_term' => $resolved['is_current_term'],
            'term_id' => $resolved['term_id'],
            'academic_year' => $academicYear,
            'semester' => $semester,
            'term_start_date' => $termStartDate,
            'term_end_date' => $termEndDate,
            'auto_switched' => $resolved['auto_switched']
        ]);
        exit;
    }

    /**
     * บันทึกข้อมูลประจำวัน (AJAX)
     */
    public function saveDate()
    {
        Auth::requireApproved();
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        if (!ClassroomAdminTermHelper::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'เซสชันหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าเว็บแล้วลองใหม่']);
            exit;
        }

        $classroomId = trim((string)($_POST['classroom_id'] ?? ''));
        $date = trim((string)($_POST['date'] ?? ''));
        $termId = $_POST['term_id'] ?? null;
        $recordsJson = $_POST['records'] ?? '{}';
        $dailyRecords = json_decode($recordsJson, true);

        if (!$classroomId || !$date || !is_array($dailyRecords)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วนหรือไม่ถูกต้อง']);
            exit;
        }

        if (!ClassroomAdminTermHelper::isValidDate($date)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'รูปแบบวันที่ไม่ถูกต้อง']);
            exit;
        }

        $writeCheck = ClassroomAdminTermHelper::validateWriteAccess($this->academicYearModel, $termId, $date, null);
        if (!$writeCheck['allowed']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => $writeCheck['message']]);
            exit;
        }
        $currentTerm = $writeCheck['term'];

        $academicYear = $currentTerm['year'];
        $semester = $currentTerm['semester'];

        // ตรวจสอบสิทธิ์
        $classroom = $this->classroomModel->findById($classroomId);
        if (!ClassroomAdminTermHelper::canAccessClassroom($classroom, Auth::user())) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'ไม่มีสิทธิ์บันทึกห้องนี้']);
            exit;
        }

        $parts = explode('-', $date);
        $monthStr = $parts[0] . '-' . $parts[1];
        $day = (int)$parts[2];

        $allowedAtt = ['/', 'ข', 'ล', 'ป', 'ส', ''];
        $allowedAct = ['/', 'x', '-', ''];

        try {
            // Load existing monthly records
            $attRecord = $this->attendanceModel->findMonthlyRecord($classroomId, $academicYear, $semester, $monthStr);
            $milkRecord = $this->milkModel->findMonthlyRecord($classroomId, $academicYear, $semester, $monthStr);
            $lunchRecord = $this->lunchModel->findMonthlyRecord($classroomId, $academicYear, $semester, $monthStr);
            $tbRecord = $this->toothbrushModel->findMonthlyRecord($classroomId, $academicYear, $semester, $monthStr);
            $savingsRecord = $this->savingsModel->findMonthlyRecord($classroomId, $academicYear, $semester, $monthStr);

            $attData = $attRecord ? json_decode(json_encode($attRecord['records']), true) : [];
            $milkData = $milkRecord ? json_decode(json_encode($milkRecord['records']), true) : [];
            $lunchData = $lunchRecord ? json_decode(json_encode($lunchRecord['records']), true) : [];
            $tbData = $tbRecord ? json_decode(json_encode($tbRecord['records']), true) : [];
            $savingsData = $savingsRecord ? json_decode(json_encode($savingsRecord['records']), true) : [];

            // Update with sanitized daily values
            foreach ($dailyRecords as $sId => $studentData) {
                $sid = trim((string)$sId);
                if ($sid === '' || !preg_match('/^[a-fA-F0-9]{24}$/', $sid) || !is_array($studentData)) {
                    continue;
                }
                if (!isset($attData[$sid]) || !is_array($attData[$sid])) $attData[$sid] = [];
                if (!isset($milkData[$sid]) || !is_array($milkData[$sid])) $milkData[$sid] = [];
                if (!isset($lunchData[$sid]) || !is_array($lunchData[$sid])) $lunchData[$sid] = [];
                if (!isset($tbData[$sid]) || !is_array($tbData[$sid])) $tbData[$sid] = [];
                if (!isset($savingsData[$sid]) || !is_array($savingsData[$sid])) $savingsData[$sid] = [];

                if (isset($studentData['attendance']) && is_scalar($studentData['attendance'])) {
                    $v = (string)$studentData['attendance'];
                    if (in_array($v, $allowedAtt, true)) $attData[$sid][$day] = $v;
                }
                if (isset($studentData['milk']) && is_scalar($studentData['milk'])) {
                    $v = (string)$studentData['milk'];
                    if (in_array($v, $allowedAct, true)) $milkData[$sid][$day] = $v;
                }
                if (isset($studentData['lunch']) && is_scalar($studentData['lunch'])) {
                    $v = (string)$studentData['lunch'];
                    if (in_array($v, $allowedAct, true)) $lunchData[$sid][$day] = $v;
                }
                if (isset($studentData['toothbrush']) && is_scalar($studentData['toothbrush'])) {
                    $v = (string)$studentData['toothbrush'];
                    if (in_array($v, $allowedAct, true)) $tbData[$sid][$day] = $v;
                }
                if (isset($studentData['savings']) && is_scalar($studentData['savings'])) {
                    $digits = preg_replace('/[^0-9]/', '', (string)$studentData['savings']);
                    $num = $digits === '' ? 0 : min((int)$digits, 1000000);
                    $savingsData[$sid][$day] = (string)$num;
                }
            }

            // Save back
            $this->attendanceModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $monthStr, $attData);
            $this->milkModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $monthStr, $milkData);
            $this->lunchModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $monthStr, $lunchData);
            $this->toothbrushModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $monthStr, $tbData);
            $this->savingsModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $monthStr, $savingsData);

            echo json_encode(['success' => true]);
        } catch (\Throwable $e) {
            error_log('DailyRecordController::saveDate error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง']);
        }
        exit;
    }
}
