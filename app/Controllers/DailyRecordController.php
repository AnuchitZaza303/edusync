<?php
/**
 * EduSync - Controller: DailyRecordController
 * จัดการระบบบันทึกกิจกรรมประจำวัน (แบบรวม)
 */

namespace App\Controllers;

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

        $classrooms = $this->classroomModel->findByTeacher($userId);
        $currentTerm = $this->academicYearModel->getCurrent();
        
        $pageTitle = 'บันทึกกิจกรรมประจำวัน (รวม)';
        $content = BASE_PATH . '/views/daily_record/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * โหลดข้อมูลประจำวัน (AJAX)
     */
    public function loadDate()
    {
        Auth::requireApproved();
        header('Content-Type: application/json; charset=utf-8');

        $classroomId = $_GET['classroom_id'] ?? '';
        $date = $_GET['date'] ?? date('Y-m-d'); // format YYYY-MM-DD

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
                $studentsInRoom[] = [
                    'id' => (string) $s['_id'],
                    'student_id' => $s['student_id'] ?? '-',
                    'full_name' => ($s['prefix'] ?? '') . ($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? '')
                ];
            }
        }

        $currentTerm = $this->academicYearModel->getCurrent();
        if (!$currentTerm) {
            echo json_encode(['success' => false, 'message' => 'ไม่มีการตั้งค่าปีการศึกษาปัจจุบัน']);
            exit;
        }

        $academicYear = $currentTerm['year'];
        $semester = $currentTerm['semester'];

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

        $attData = $attRecord ? $attRecord['records'] : [];
        $milkData = $milkRecord ? $milkRecord['records'] : [];
        $lunchData = $lunchRecord ? $lunchRecord['records'] : [];
        $tbData = $tbRecord ? $tbRecord['records'] : [];
        $savingsData = $savingsRecord ? $savingsRecord['records'] : [];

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
        
        $termStartDate = $currentTerm['start_date'] ?? null;
        $termEndDate = $currentTerm['end_date'] ?? null;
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
            'holiday_name' => $holidayName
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
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        $classroomId = $_POST['classroom_id'] ?? '';
        $date = $_POST['date'] ?? '';
        $recordsJson = $_POST['records'] ?? '{}';
        $dailyRecords = json_decode($recordsJson, true);

        if (!$classroomId || !$date) {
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

        // ตรวจสอบสิทธิ์
        $user = Auth::user();
        $classroom = $this->classroomModel->findById($classroomId);
        $isAdmin = ($user['role'] ?? '') === 'admin';
        $isTeacher1 = ($classroom['teacher_id'] ?? '') === (string)$user['id'];
        $isTeacher2 = ($classroom['teacher_id_2'] ?? '') === (string)$user['id'];
        
        if (!$classroom || (!$isAdmin && !$isTeacher1 && !$isTeacher2)) {
            echo json_encode(['success' => false, 'message' => 'ไม่มีสิทธิ์บันทึกห้องนี้']);
            exit;
        }

        $parts = explode('-', $date);
        $monthStr = $parts[0] . '-' . $parts[1];
        $day = (int)$parts[2];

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

            // Update with new daily values
            foreach ($dailyRecords as $sId => $studentData) {
                if (!isset($attData[$sId])) $attData[$sId] = [];
                if (!isset($milkData[$sId])) $milkData[$sId] = [];
                if (!isset($lunchData[$sId])) $lunchData[$sId] = [];
                if (!isset($tbData[$sId])) $tbData[$sId] = [];
                if (!isset($savingsData[$sId])) $savingsData[$sId] = [];

                if (isset($studentData['attendance'])) $attData[$sId][$day] = $studentData['attendance'];
                if (isset($studentData['milk'])) $milkData[$sId][$day] = $studentData['milk'];
                if (isset($studentData['lunch'])) $lunchData[$sId][$day] = $studentData['lunch'];
                if (isset($studentData['toothbrush'])) $tbData[$sId][$day] = $studentData['toothbrush'];
                
                // For savings, missing or empty might mean 0
                if (isset($studentData['savings'])) {
                    $val = $studentData['savings'];
                    if ($val === '') $val = '0';
                    $savingsData[$sId][$day] = $val;
                }
            }

            // Save back
            $this->attendanceModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $monthStr, $attData);
            $this->milkModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $monthStr, $milkData);
            $this->lunchModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $monthStr, $lunchData);
            $this->toothbrushModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $monthStr, $tbData);
            $this->savingsModel->saveMonthlyRecord($classroomId, $academicYear, $semester, $monthStr, $savingsData);

            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
}
