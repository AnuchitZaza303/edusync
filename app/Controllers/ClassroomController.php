<?php
/**
 * EduSync - Controller: Classroom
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


class ClassroomController
{
    private Classroom $classroomModel;
    private User $userModel;
    private Student $studentModel;
    private AcademicYear $academicYearModel;

    public function __construct()
    {
        // บังคับให้เป็น Admin หรือ ฝ่ายวิชาการ เท่านั้นที่เข้าถึงได้
        Auth::requireAcademicOrAdmin();

        $this->classroomModel = new Classroom();
        $this->userModel = new User();
        $this->studentModel = new Student();
        $this->academicYearModel = new AcademicYear();
    }

    /**
     * หน้าแสดงรายการห้องเรียนทั้งหมด
     */
    public function index()
    {
        $classrooms = $this->classroomModel->findAll();
        $teachers = $this->userModel->findByRoles(['teacher', 'user']);
        $currentYear = $this->academicYearModel->getCurrent();
        $students = $this->studentModel->findAll();

        // นับจำนวนนักเรียนในแต่ละห้อง
        $studentCounts = [];
        foreach ($students as $s) {
            $class = $s['class'] ?? '';
            $room = $s['raw_data']['ห้อง'] ?? '';
            $key = $class . '_' . $room;
            if (!isset($studentCounts[$key])) {
                $studentCounts[$key] = 0;
            }
            $studentCounts[$key]++;
        }

        $pageTitle = 'จัดการชั้นเรียน';
        $content = BASE_PATH . '/views/classroom/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * สร้างห้องเรียน
     */
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $currentYear = $this->academicYearModel->getCurrent();
                $yearName = $currentYear ? $currentYear['year'] : 'ไม่ระบุ';

                $data = [
                    'level' => $_POST['level'] ?? '',
                    'room' => $_POST['room'] ?? '',
                    'teacher_id' => $_POST['teacher_id'] ?: null,
                    'teacher_id_2' => $_POST['teacher_id_2'] ?: null,
                    'academic_year' => $yearName
                ];

                $this->classroomModel->create($data);
                $_SESSION['success'] = 'สร้างห้องเรียนเรียบร้อยแล้ว';
            } catch (\Throwable $e) {
                error_log('ClassroomController::store error: ' . $e->getMessage());
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการสร้างห้องเรียน';
            }
        }
        header('Location: ' . BASE_URL . '/classroom');
        exit;
    }

    /**
     * ลบห้องเรียน
     */
    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id'])) {
            try {
                $this->classroomModel->delete($_POST['id']);
                $_SESSION['success'] = 'ลบห้องเรียนเรียบร้อยแล้ว';
            } catch (\Throwable $e) {
                error_log('ClassroomController::delete error: ' . $e->getMessage());
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการลบห้องเรียน';
            }
        }
        header('Location: ' . BASE_URL . '/classroom');
        exit;
    }

    /**
     * มอบหมายครูประจำชั้น
     */
    public function assignTeacher()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id'])) {
            try {
                $this->classroomModel->update($_POST['id'], [
                    'teacher_id' => $_POST['teacher_id'] ?: null,
                    'teacher_id_2' => $_POST['teacher_id_2'] ?: null
                ]);
                $_SESSION['success'] = 'มอบหมายครูประจำชั้นเรียบร้อยแล้ว';
            } catch (\Throwable $e) {
                error_log('ClassroomController::assignTeacher error: ' . $e->getMessage());
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการมอบหมายครูประจำชั้น';
            }
        }
        header('Location: ' . BASE_URL . '/classroom');
        exit;
    }

    /**
     * หน้าจัดการนักเรียนในห้องเรียน
     */
    public function manageStudents()
    {
        $id = $_GET['id'] ?? '';
        if (!$id) {
            header('Location: ' . BASE_URL . '/classroom');
            exit;
        }

        $classroom = $this->classroomModel->findById($id);
        if (!$classroom) {
            header('Location: ' . BASE_URL . '/classroom');
            exit;
        }

        $allStudents = $this->studentModel->findAll();
        
        $studentsInRoom = [];
        $availableStudents = []; // นักเรียนชั้นเดียวกัน ที่ยังไม่มีห้อง

        foreach ($allStudents as $s) {
            $class = $s['class'] ?? '';
            $room = $s['raw_data']['ห้อง'] ?? '';
            $status = $s['status'] ?? 'กำลังศึกษา';

            // เอาเฉพาะนักเรียนที่กำลังศึกษา
            if ($status === 'กำลังศึกษา') {
                if ($class === $classroom['level'] && $room === $classroom['room']) {
                    $studentsInRoom[] = $s;
                } else if ($class === $classroom['level'] && empty($room)) {
                    $availableStudents[] = $s;
                }
            }
        }

        $pageTitle = 'จัดการนักเรียน: ' . $classroom['level'] . '/' . $classroom['room'];
        $content = BASE_PATH . '/views/classroom/students.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * บันทึกการเพิ่มนักเรียนเข้าห้อง
     */
    public function addStudents()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['classroom_id'])) {
            try {
                $classroomId = $_POST['classroom_id'];
                $classroom = $this->classroomModel->findById($classroomId);
                
                if ($classroom && !empty($_POST['student_ids'])) {
                    $studentIds = $_POST['student_ids'];
                    $roomName = $classroom['room'];
                    
                    $count = 0;
                    foreach ($studentIds as $sId) {
                        $this->studentModel->update($sId, [
                            'raw_data.ห้อง' => $roomName
                        ]);
                        $count++;
                    }
                    $_SESSION['success'] = "เพิ่มนักเรียนเข้าห้องเรียบร้อยแล้ว $count คน";
                }
            } catch (\Throwable $e) {
                error_log('ClassroomController::addStudents error: ' . $e->getMessage());
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการเพิ่มนักเรียนเข้าห้อง';
            }
            header('Location: ' . BASE_URL . '/classroom/students?id=' . $_POST['classroom_id']);
            exit;
        }
        header('Location: ' . BASE_URL . '/classroom');
        exit;
    }

    /**
     * นำนักเรียนออกจากห้อง (ลบห้อง)
     */
    public function removeStudent()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['student_id'])) {
            try {
                $this->studentModel->update($_POST['student_id'], [
                    'raw_data.ห้อง' => ''
                ]);
                $_SESSION['success'] = "นำนักเรียนออกจากห้องเรียบร้อยแล้ว";
            } catch (\Throwable $e) {
                error_log('ClassroomController::removeStudent error: ' . $e->getMessage());
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการนำนักเรียนออกจากห้อง';
            }
            if (!empty($_POST['classroom_id'])) {
                header('Location: ' . BASE_URL . '/classroom/students?id=' . $_POST['classroom_id']);
                exit;
            }
        }
        header('Location: ' . BASE_URL . '/classroom');
        exit;
    }
}
