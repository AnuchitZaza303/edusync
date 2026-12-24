<?php
/**
 * EduSync - Controller: GrowthController
 * ควบคุมการทำงานของระบบบันทึกน้ำหนักและส่วนสูง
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


class GrowthController
{
    private Classroom $classroomModel;
    private Student $studentModel;
    private AcademicYear $academicYearModel;
    private Growth $growthModel;

    public function __construct()
    {
        $this->classroomModel = new Classroom();
        $this->studentModel = new Student();
        $this->academicYearModel = new AcademicYear();
        $this->growthModel = new Growth();
    }

    /**
     * หน้าหลัก บันทึกน้ำหนักและส่วนสูง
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
        
        $activeTab = 'growth';
        $pageTitle = 'บันทึกน้ำหนักและส่วนสูง - ธุรการชั้นเรียน';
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

        $record = $this->growthModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
        $savedData = $record ? $record['records'] : [];
        $savedDataMap = [];
        foreach ($savedData as $item) {
            $itemArr = (array)$item;
            if (!empty($itemArr['student_id'])) {
                $savedDataMap[(string)$itemArr['student_id']] = $itemArr;
            }
        }
        $recordedStudentIds = array_keys($savedDataMap);

        // Target Date for age calculation
        // ใช้วันที่ปัจจุบันเป็นเกณฑ์สำหรับทุกๆ เดือน (เพื่อความสม่ำเสมอและตรงกับความรู้สึกของผู้ใช้ว่า "ถึงวันเกิดหรือยัง")
        $currentDay = date('d');
        $lastDayOfMonth = date('t', strtotime($yearMonth . '-01'));
        if ($currentDay > $lastDayOfMonth) {
            $currentDay = $lastDayOfMonth;
        }
        $targetDate = new \DateTime($yearMonth . '-' . $currentDay);
        // ดึงเด็กในห้อง
        $allStudents = $this->studentModel->findAll();
        $resolvedStudents = ClassroomAdminTermHelper::resolveStudentsForClassroom($allStudents, $classroom, $recordedStudentIds, $isReadOnly);
        $studentsInRoom = [];
        foreach ($resolvedStudents as $s) {
            $studentIdStr = (string) $s['_id'];
            
            // คำนวณอายุ
            $ageYears = '-';
            $ageMonths = '-';
            $birthDateStr = $s['raw_data']['วันเกิด'] ?? '';
            if ($birthDateStr) {
                $parts = explode('/', $birthDateStr);
                if (count($parts) === 3) {
                    $d = (int)$parts[0];
                    $m = (int)$parts[1];
                    $y = (int)$parts[2] - 543; // แปลงพ.ศ. เป็น ค.ศ.
                    $birthDate = new \DateTime("$y-$m-$d");
                    
                    $interval = $birthDate->diff($targetDate);
                    if ($interval->invert === 0) {
                        $ageYears = $interval->y;
                        $ageMonths = $interval->m;
                    }
                }
            }

            $existing = $savedDataMap[$studentIdStr] ?? null;
            $savedAgeY = ($existing !== null && isset($existing['age_years']) && $existing['age_years'] !== '' && $existing['age_years'] !== '-') ? $existing['age_years'] : $ageYears;
            $savedAgeM = ($existing !== null && isset($existing['age_months']) && $existing['age_months'] !== '' && $existing['age_months'] !== '-') ? $existing['age_months'] : $ageMonths;

            $studentsInRoom[] = [
                'id' => $studentIdStr,
                'student_number' => $s['student_id'] ?? '-',
                'prefix' => $s['prefix'] ?? '',
                'full_name' => ($s['prefix'] ?? '') . ($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''),
                'gender' => $s['gender'] ?? ($s['raw_data']['เพศ'] ?? '-'),
                'age_years' => $savedAgeY,
                'age_months' => $savedAgeM,
                'weight' => $existing['weight'] ?? '',
                'height' => $existing['height'] ?? '',
                'weight_criteria' => $existing['weight_criteria'] ?? '',
                'height_criteria' => $existing['height_criteria'] ?? '',
                'wfh_criteria' => $existing['wfh_criteria'] ?? '',
                'remarks' => $existing['remarks'] ?? ''
            ];
        }

        echo json_encode([
            'success' => true,
            'students' => $studentsInRoom,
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
        $recordsJson = $_POST['records'] ?? '[]';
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

        $cleanRecords = ClassroomAdminTermHelper::sanitizeGrowthRecords($records);

        try {
            $this->growthModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth, $cleanRecords);
            echo json_encode(['success' => true]);
        } catch (\Throwable $e) {
            error_log('GrowthController::save error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง']);
        }
        exit;
    }

    /**
     * พิมพ์รายงานน้ำหนักส่วนสูง
     */
    public function print()
    {
        Auth::requireApproved();
        $classroomId = trim((string)($_GET['classroom_id'] ?? ''));
        $yearMonth = trim((string)($_GET['month'] ?? date('Y-m'))); // format YYYY-MM
        $termId = $_GET['term_id'] ?? null;
        $format = $_GET['format'] ?? 'pdf';

        if (!$classroomId) {
            http_response_code(400);
            die('Missing classroom_id');
        }

        if (!ClassroomAdminTermHelper::isValidYearMonth($yearMonth)) {
            http_response_code(400);
            die('รูปแบบเดือนไม่ถูกต้อง');
        }

        $classroom = $this->classroomModel->findById($classroomId);
        if (!$classroom) {
            http_response_code(404);
            die('Classroom not found');
        }

        if (!ClassroomAdminTermHelper::canAccessClassroom($classroom, Auth::user())) {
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

        $record = $this->growthModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
        $savedData = $record ? $record['records'] : [];
        $savedDataMap = [];
        foreach ($savedData as $item) {
            $itemArr = (array)$item;
            if (!empty($itemArr['student_id'])) {
                $savedDataMap[(string)$itemArr['student_id']] = $itemArr;
            }
        }
        $recordedStudentIds = array_keys($savedDataMap);

        $currentDay = date('d');
        $lastDayOfMonth = date('t', strtotime($yearMonth . '-01'));
        if ($currentDay > $lastDayOfMonth) {
            $currentDay = $lastDayOfMonth;
        }
        $targetDate = new \DateTime($yearMonth . '-' . $currentDay);
        
        $allStudents = $this->studentModel->findAll();
        $resolvedStudents = ClassroomAdminTermHelper::resolveStudentsForClassroom($allStudents, $classroom, $recordedStudentIds, $resolved['is_readonly']);
        $studentsInRoom = [];
        foreach ($resolvedStudents as $s) {
            $studentIdStr = (string) $s['_id'];
            
            $ageYears = '-';
            $ageMonths = '-';
            $birthDateStr = $s['raw_data']['วันเกิด'] ?? '';
            if ($birthDateStr) {
                $parts = explode('/', $birthDateStr);
                if (count($parts) === 3) {
                    $d = (int)$parts[0];
                    $m = (int)$parts[1];
                    $y = (int)$parts[2] - 543;
                    $birthDate = new \DateTime("$y-$m-$d");
                    
                    $interval = $birthDate->diff($targetDate);
                    if ($interval->invert === 0) {
                        $ageYears = $interval->y;
                        $ageMonths = $interval->m;
                    }
                }
            }

            $existing = $savedDataMap[$studentIdStr] ?? null;
            $savedAgeY = ($existing !== null && isset($existing['age_years']) && $existing['age_years'] !== '' && $existing['age_years'] !== '-') ? $existing['age_years'] : $ageYears;
            $savedAgeM = ($existing !== null && isset($existing['age_months']) && $existing['age_months'] !== '' && $existing['age_months'] !== '-') ? $existing['age_months'] : $ageMonths;

            $studentsInRoom[] = [
                'id' => $studentIdStr,
                'student_number' => $s['student_id'] ?? '-',
                'prefix' => $s['prefix'] ?? '',
                'full_name' => ($s['prefix'] ?? '') . ($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''),
                'gender' => $s['gender'] ?? ($s['raw_data']['เพศ'] ?? '-'),
                'age_years' => $savedAgeY,
                'age_months' => $savedAgeM,
                'weight' => $existing['weight'] ?? '',
                'height' => $existing['height'] ?? '',
                'weight_criteria' => $existing['weight_criteria'] ?? '',
                'height_criteria' => $existing['height_criteria'] ?? '',
                'wfh_criteria' => $existing['wfh_criteria'] ?? '',
                'remarks' => $existing['remarks'] ?? ''
            ];
        }

        $schoolSettings = SystemSetting::getAll();
        
        require BASE_PATH . '/views/classroom_admin/growth_print.php';
    }
}
