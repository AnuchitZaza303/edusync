<?php
/**
 * EduSync - Controller: ToothbrushController
 * ควบคุมการทำงานของระบบบันทึกการแปรงฟัน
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


class ToothbrushController
{
    private Classroom $classroomModel;
    private Student $studentModel;
    private AcademicYear $academicYearModel;
    private Toothbrush $toothbrushModel;
    private CustomHoliday $customHolidayModel;

    public function __construct()
    {
        $this->classroomModel = new Classroom();
        $this->studentModel = new Student();
        $this->academicYearModel = new AcademicYear();
        $this->toothbrushModel = new Toothbrush();
        $this->customHolidayModel = new CustomHoliday();
    }

    /**
     * หน้าหลัก บันทึกการแปรงฟัน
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
        
        $pageTitle = 'บันทึกการแปรงฟัน';
        $content = BASE_PATH . '/views/toothbrush/index.php';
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

        // ดึงเด็กในห้อง
        $allStudents = $this->studentModel->findAll();
        $studentsInRoom = [];
        foreach ($allStudents as $s) {
            $class = $s['class'] ?? '';
            $room = $s['raw_data']['ห้อง'] ?? '';
            $status = $s['status'] ?? 'กำลังศึกษา';

            if ($status === 'กำลังศึกษา' && $class === $classroom['level'] && $room === $classroom['room']) {
                // จัดโครงสร้างให้ส่งไป JS ง่ายๆ
                $studentsInRoom[] = [
                    'id' => (string) $s['_id'],
                    'student_id' => $s['student_id'] ?? '-',
                    'full_name' => ($s['prefix'] ?? '') . ($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')
                ];
            }
        }

        // ดึงเทอมปัจจุบัน เพื่อเอา academic_year, semester
        $currentTerm = $this->academicYearModel->getCurrent();
        if (!$currentTerm) {
            echo json_encode(['success' => false, 'message' => 'ไม่มีการตั้งค่าปีการศึกษาปัจจุบัน']);
            exit;
        }

        $academicYear = $currentTerm['year'];
        $semester = $currentTerm['semester'];

        $record = $this->toothbrushModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
        $attendanceData = $record ? $record['records'] : [];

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
            'term_start_date' => $currentTerm['start_date'] ?? null,
            'term_end_date' => $currentTerm['end_date'] ?? null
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
        $recordsJson = $_POST['records'] ?? '{}';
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
            $success = $this->toothbrushModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth, $records);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
}
