<?php
/**
 * EduSync - Controller: AttendanceController
 * จัดการระบบบันทึกการมาเรียน
 */

namespace App\Controllers\ClassroomAdmin;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Milk;
use App\Models\Lunch;
use App\Models\Toothbrush;
use App\Models\Growth;
use App\Models\AcademicYear;
use App\Models\SystemSetting;
use App\Models\CustomHoliday;
use App\Models\User;
use App\Helpers\ThaiHolidayHelper;
use App\Helpers\ClassroomAdminTermHelper;
use App\Middleware\Auth;


class AttendanceController
{
    private Classroom $classroomModel;
    private Student $studentModel;
    private AcademicYear $academicYearModel;
    private Attendance $attendanceModel;
    private CustomHoliday $customHolidayModel;

    public function __construct()
    {
        $this->classroomModel = new Classroom();
        $this->studentModel = new Student();
        $this->academicYearModel = new AcademicYear();
        $this->attendanceModel = new Attendance();
        $this->customHolidayModel = new CustomHoliday();
    }

    /**
     * หน้าหลัก บันทึกการมาเรียน
     */
    public function index()
    {
        Auth::requireApproved();
        $user = Auth::user();
        
        $userId = (string) $user['id'];

        // หาว่า user สอนห้องไหนบ้าง (เฉพาะห้องที่ถูกมอบหมาย)
        $classrooms = Auth::isAdmin() ? $this->classroomModel->findAll() : $this->classroomModel->findByTeacher($userId);

        // ดึงเทอมที่เลือก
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
        
        $activeTab = 'attendance';
        $pageTitle = 'บันทึกการมาเรียน - ธุรการชั้นเรียน';
        $content = BASE_PATH . '/views/classroom_admin/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * โหลดข้อมูลประจำเดือน (AJAX)
     */
    public function loadMonth()
    {
        Auth::requireApproved();
        header('Content-Type: application/json; charset=utf-8');

        $classroomId = trim((string)($_GET['classroom_id'] ?? ''));
        $yearMonth = trim((string)($_GET['month'] ?? date('Y-m'))); // format YYYY-MM
        $termId = $_GET['term_id'] ?? null;

        if (!$classroomId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing classroom_id']);
            exit;
        }

        if (!ClassroomAdminTermHelper::isValidYearMonth($yearMonth)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'รูปแบบเดือนไม่ถูกต้อง']);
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

        $resolved = ClassroomAdminTermHelper::resolveForMonth($this->academicYearModel, $termId, $yearMonth);
        $activeTerm = $resolved['term'];
        if (!$activeTerm) {
            echo json_encode(['success' => false, 'message' => 'ไม่มีการตั้งค่าปีการศึกษา']);
            exit;
        }

        $academicYear = $resolved['academic_year'];
        $semester = $resolved['semester'];
        $isReadOnly = $resolved['is_readonly'];

        $record = $this->attendanceModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
        $attendanceData = $record ? $record['records'] : [];
        $recordedStudentIds = $record ? array_keys((array)$record['records']) : [];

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

        // คำนวณวันหยุด
        $parts = explode('-', $yearMonth);
        $year = (int)$parts[0];
        $month = (int)$parts[1];
        
        $customHolidays = $this->customHolidayModel->getHolidays($year, $month);
        $holidays = ThaiHolidayHelper::getHolidaysForMonth($year, $month, $customHolidays);

        echo json_encode([
            'success' => true,
            'students' => $studentsInRoom,
            'attendance' => $attendanceData,
            'holidays' => $holidays,
            'term_start_date' => $activeTerm['start_date'] ?? null,
            'term_end_date' => $activeTerm['end_date'] ?? null,
            'is_readonly' => $isReadOnly,
            'is_current_term' => $resolved['is_current_term'],
            'term_id' => $resolved['term_id'],
            'academic_year' => $academicYear,
            'semester' => $semester,
            'auto_switched' => $resolved['auto_switched']
        ]);
        exit;
    }

    /**
     * บันทึกข้อมูลประจำเดือน (AJAX)
     */
    public function save()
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
        $yearMonth = trim((string)($_POST['month'] ?? ''));
        $termId = $_POST['term_id'] ?? null;
        $recordsJson = $_POST['records'] ?? '{}';
        $records = json_decode($recordsJson, true);

        if (!$classroomId || !$yearMonth || !is_array($records)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วนหรือไม่ถูกต้อง']);
            exit;
        }

        if (!ClassroomAdminTermHelper::isValidYearMonth($yearMonth)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'รูปแบบเดือนไม่ถูกต้อง']);
            exit;
        }

        $writeCheck = ClassroomAdminTermHelper::validateWriteAccess($this->academicYearModel, $termId, null, $yearMonth);
        if (!$writeCheck['allowed']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => $writeCheck['message']]);
            exit;
        }
        $currentTerm = $writeCheck['term'];

        $academicYear = $currentTerm['year'];
        $semester = $currentTerm['semester'];

        // ตรวจสอบสิทธิ์ (ครูประจำชั้นห้องนั้นเท่านั้น)
        $classroom = $this->classroomModel->findById($classroomId);
        if (!ClassroomAdminTermHelper::canAccessClassroom($classroom, Auth::user())) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'ไม่มีสิทธิ์บันทึกห้องนี้']);
            exit;
        }

        $cleanRecords = ClassroomAdminTermHelper::sanitizeMonthlyGridRecords($records, ['/', 'ล', 'ป', 'ข', 'ส', '']);

        try {
            $this->attendanceModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth, $cleanRecords);
            echo json_encode(['success' => true]);
        } catch (\Throwable $e) {
            error_log('AttendanceController::save error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง']);
        }
        exit;
    }

    /**
     * พิมพ์รายงานการมาเรียน
     */
    public function print()
    {
        Auth::requireApproved();
        $user = Auth::user();

        $classroomId = trim((string)($_GET['classroom_id'] ?? ''));
        $yearMonth = trim((string)($_GET['month'] ?? date('Y-m'))); // format YYYY-MM
        $termId = $_GET['term_id'] ?? null;
        
        if (!$classroomId) {
            http_response_code(400);
            die('กรุณาระบุห้องเรียน');
        }

        if (!ClassroomAdminTermHelper::isValidYearMonth($yearMonth)) {
            http_response_code(400);
            die('รูปแบบเดือนไม่ถูกต้อง');
        }

        $classroom = $this->classroomModel->findById($classroomId);
        if (!$classroom) {
            http_response_code(404);
            die('ไม่พบข้อมูลห้องเรียน');
        }

        if (!ClassroomAdminTermHelper::canAccessClassroom($classroom, $user)) {
            http_response_code(403);
            die('คุณไม่มีสิทธิ์เข้าถึงข้อมูลห้องเรียนนี้');
        }

        $resolved = ClassroomAdminTermHelper::resolveForMonth($this->academicYearModel, $termId, $yearMonth);
        $currentTerm = $resolved['term'];
        if (!$currentTerm) {
            die('ไม่มีการตั้งค่าปีการศึกษา');
        }

        $academicYear = $resolved['academic_year'];
        $semester = $resolved['semester'];

        $record = $this->attendanceModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
        $attendanceData = $record ? $record['records'] : [];
        $recordedStudentIds = $record ? array_keys((array)$record['records']) : [];

        // ดึงเด็กในห้อง
        $allStudents = $this->studentModel->findAll();
        $resolvedStudents = ClassroomAdminTermHelper::resolveStudentsForClassroom($allStudents, $classroom, $recordedStudentIds, $resolved['is_readonly']);
        $studentsInRoom = [];
        foreach ($resolvedStudents as $s) {
            $studentsInRoom[] = [
                'id' => (string) $s['_id'],
                'student_id' => $s['student_id'] ?? '-',
                'full_name' => ($s['prefix'] ?? '') . ($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')
            ];
        }

        // คำนวณวันหยุด
        $parts = explode('-', $yearMonth);
        $year = (int)$parts[0];
        $month = (int)$parts[1];
        
        $customHolidays = $this->customHolidayModel->getHolidays($year, $month);
        $holidays = ThaiHolidayHelper::getHolidaysForMonth($year, $month, $customHolidays);
        
        $daysInMonth = (int) date('t', mktime(0, 0, 0, $month, 1, $year));
        $thaiMonths = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
        ];
        $thaiMonthName = $thaiMonths[$month] ?? '';
        $thaiYear = $year + 543;

        require BASE_PATH . '/views/classroom_admin/attendance_print.php';
    }
}
