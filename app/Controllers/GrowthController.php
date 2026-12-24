<?php
/**
 * EduSync - Controller: GrowthController
 * ควบคุมการทำงานของระบบบันทึกน้ำหนักและส่วนสูง
 */

namespace App\Controllers;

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
        $classrooms = $this->classroomModel->findByTeacher($userId);

        // ดึงเทอมปัจจุบัน
        $currentTerm = $this->academicYearModel->getCurrent();
        
        $pageTitle = 'บันทึกน้ำหนักและส่วนสูง';
        $content = BASE_PATH . '/views/growth/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * โหลดข้อมูลประจำเดือน (AJAX)
     */
    public function loadMonth()
    {
        Auth::requireApproved();
        header('Content-Type: application/json; charset=utf-8');

        $classroomId = $_GET['classroom_id'] ?? '';
        $yearMonth = $_GET['month'] ?? date('Y-m'); // format YYYY-MM

        if (!$classroomId) {
            echo json_encode(['success' => false, 'message' => 'Missing classroom_id']);
            exit;
        }

        $classroom = $this->classroomModel->findById($classroomId);
        if (!$classroom) {
            echo json_encode(['success' => false, 'message' => 'Classroom not found']);
            exit;
        }

        // ดึงเทอมปัจจุบัน เพื่อเอา academic_year, semester
        $currentTerm = $this->academicYearModel->getCurrent();
        if (!$currentTerm) {
            echo json_encode(['success' => false, 'message' => 'ไม่มีการตั้งค่าปีการศึกษาปัจจุบัน']);
            exit;
        }

        $academicYear = $currentTerm['year'];
        $semester = $currentTerm['semester'];

        $record = $this->growthModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
        $savedData = $record ? $record['records'] : [];
        $savedDataMap = [];
        foreach ($savedData as $item) {
            $savedDataMap[$item['student_id']] = $item;
        }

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
        $studentsInRoom = [];
        foreach ($allStudents as $s) {
            $class = $s['class'] ?? '';
            $room = $s['raw_data']['ห้อง'] ?? '';
            $status = $s['status'] ?? 'กำลังศึกษา';

            if ($status === 'กำลังศึกษา' && $class === $classroom['level'] && $room === $classroom['room']) {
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
                        // If targetDate is before birthDate, interval is negative conceptually, 
                        // but DateInterval diff is absolute with invert flag.
                        if ($interval->invert === 0) {
                            $ageYears = $interval->y;
                            $ageMonths = $interval->m;
                        }
                    }
                }

                $existing = $savedDataMap[$studentIdStr] ?? null;

                $studentsInRoom[] = [
                    'id' => $studentIdStr,
                    'student_number' => $s['student_id'] ?? '-', // Using student_id as number or ID
                    'prefix' => $s['prefix'] ?? '',
                    'full_name' => ($s['prefix'] ?? '') . ($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''),
                    'gender' => $s['gender'] ?? ($s['raw_data']['เพศ'] ?? '-'),
                    'age_years' => $ageYears,
                    'age_months' => $ageMonths,
                    'weight' => $existing['weight'] ?? '',
                    'height' => $existing['height'] ?? '',
                    'weight_criteria' => $existing['weight_criteria'] ?? '',
                    'height_criteria' => $existing['height_criteria'] ?? '',
                    'wfh_criteria' => $existing['wfh_criteria'] ?? '',
                    'remarks' => $existing['remarks'] ?? ''
                ];
            }
        }

        echo json_encode([
            'success' => true,
            'students' => $studentsInRoom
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
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        $classroomId = $_POST['classroom_id'] ?? '';
        $yearMonth = $_POST['month'] ?? '';
        $recordsJson = $_POST['records'] ?? '[]';
        $records = json_decode($recordsJson, true);

        if (!$classroomId || !$yearMonth) {
            echo json_encode(['success' => false, 'message' => 'Missing required data']);
            exit;
        }

        $currentTerm = $this->academicYearModel->getCurrent();
        if (!$currentTerm) {
            echo json_encode(['success' => false, 'message' => 'ไม่มีการตั้งค่าปีการศึกษาปัจจุบัน']);
            exit;
        }

        $academicYear = $currentTerm['year'];
        $semester = $currentTerm['semester'];

        // ตรวจสอบสิทธิ์ (ครูประจำชั้นห้องนั้นเท่านั้น)
        $user = Auth::user();
        $classroom = $this->classroomModel->findById($classroomId);
        $isAdmin = ($user['role'] ?? '') === 'admin';
        $isTeacher1 = ($classroom['teacher_id'] ?? '') === (string)$user['id'];
        $isTeacher2 = ($classroom['teacher_id_2'] ?? '') === (string)$user['id'];
        
        if (!$classroom || (!$isAdmin && !$isTeacher1 && !$isTeacher2)) {
            echo json_encode(['success' => false, 'message' => 'ไม่มีสิทธิ์บันทึกห้องนี้']);
            exit;
        }

        try {
            $success = $this->growthModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth, $records);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
}
