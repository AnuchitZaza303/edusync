<?php
/**
 * EduSync - Controller: ClubController
 * จัดการระบบกิจกรรมชุมนุม/ชมรม (Clubs & Student Activities) สำหรับฝ่ายวิชาการ
 */

namespace App\Controllers;

use App\Models\Club;
use App\Models\ClubMember;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use App\Middleware\Auth;
use Exception;

class ClubController
{
    private Club $clubModel;
    private ClubMember $clubMemberModel;
    private AcademicYear $academicYearModel;
    private Classroom $classroomModel;
    private Student $studentModel;
    private User $userModel;

    public function __construct()
    {
        // บังคับสิทธิ์ให้เฉพาะฝ่ายวิชาการและแอดมินเท่านั้น
        Auth::requireAcademicOrAdmin();

        $this->clubModel = new Club();
        $this->clubMemberModel = new ClubMember();
        $this->academicYearModel = new AcademicYear();
        $this->classroomModel = new Classroom();
        $this->studentModel = new Student();
        $this->userModel = new User();
    }

    /**
     * หน้าหลัก: รายการชุมนุม/ชมรมทั้งหมด
     */
    public function index(): void
    {
        $academicYears = $this->academicYearModel->findAll();
        $currentTerm = $this->academicYearModel->getCurrent();

        $selectedYear = trim($_GET['year'] ?? ($currentTerm['year'] ?? '2569'));
        $selectedSemester = trim($_GET['semester'] ?? 'all');
        $selectedCategory = trim($_GET['category'] ?? 'all');
        $selectedLevel = trim($_GET['level'] ?? 'all');
        $search = trim($_GET['search'] ?? '');

        // ดึงรายการชุมนุม
        $clubs = $this->clubModel->findAll(
            $selectedYear,
            $selectedSemester,
            $selectedCategory,
            $selectedLevel,
            $search
        );

        // ดึงสรุปสถิติ
        $summary = $this->clubModel->getSummary($selectedYear, $selectedSemester);

        // ดึงระดับชั้นที่มีในระบบ
        $classrooms = $this->classroomModel->findAll();
        $levels = [];
        foreach ($classrooms as $c) {
            if (!empty($c['level']) && !in_array($c['level'], $levels)) {
                $levels[] = $c['level'];
            }
        }
        if (empty($levels)) {
            $levels = ['ป.1', 'ป.2', 'ป.3', 'ป.4', 'ป.5', 'ป.6'];
        }

        // ดึงรายชื่อครูและบุคลากรสำหรับเป็นตัวเลือกครูที่ปรึกษา
        $allUsers = $this->userModel->findAll();
        $teachers = [];
        foreach ($allUsers as $u) {
            $name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));
            if (!empty($name)) {
                $teachers[] = [
                    'id'   => (string) ($u['_id'] ?? ''),
                    'name' => $name,
                    'role' => $u['role'] ?? 'teacher'
                ];
            }
        }

        $categories = Club::CATEGORIES;

        $pageTitle = 'กิจกรรมชุมนุม/ชมรม - ฝ่ายวิชาการ';
        $content = BASE_PATH . '/views/club/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * หน้ารายชื่อสมาชิกและการนำนักเรียนเข้าชุมนุม
     */
    public function members(): void
    {
        $clubId = trim($_GET['id'] ?? '');
        if (empty($clubId)) {
            header('Location: ' . BASE_URL . '/club');
            exit;
        }

        $club = $this->clubModel->findById($clubId);
        if (!$club) {
            header('Location: ' . BASE_URL . '/club');
            exit;
        }

        $members = $this->clubMemberModel->findByClubId($clubId);

        // ดึงระดับชั้นและห้องเรียนสำหรับเปิด Modal เลือกนักเรียน
        $classrooms = $this->classroomModel->findAll();
        $levels = [];
        foreach ($classrooms as $c) {
            if (!empty($c['level']) && !in_array($c['level'], $levels)) {
                $levels[] = $c['level'];
            }
        }
        if (empty($levels)) {
            $levels = ['ป.1', 'ป.2', 'ป.3', 'ป.4', 'ป.5', 'ป.6'];
        }

        $categories = Club::CATEGORIES;

        $pageTitle = 'สมาชิกชุมนุม ' . htmlspecialchars($club['name']) . ' - EduSync';
        $content = BASE_PATH . '/views/club/members.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * บันทึกสร้างชุมนุมใหม่ (AJAX)
     */
    public function store(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $category = trim($_POST['category'] ?? 'ทักษะชีวิตและอาชีพ');
        $teacherName = trim($_POST['teacher_name'] ?? '');
        $teacherId = trim($_POST['teacher_id'] ?? '');
        $coTeacherName = trim($_POST['co_teacher_name'] ?? '');
        $targetLevels = $_POST['target_levels'] ?? ['all'];
        $capacity = (int) ($_POST['capacity'] ?? 30);
        $location = trim($_POST['location'] ?? 'ห้องเรียน');
        $meetingDayTime = trim($_POST['meeting_day_time'] ?? 'วันพุธ คาบที่ 7 (14:30 - 15:30)');
        $academicYear = trim($_POST['academic_year'] ?? '2569');
        $semester = trim($_POST['semester'] ?? 'all');
        $description = trim($_POST['description'] ?? '');

        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'กรุณากรอกชื่อกิจกรรมชุมนุม/ชมรม']);
            return;
        }

        if (empty($teacherName)) {
            echo json_encode(['success' => false, 'message' => 'กรุณาระบุชื่อครูที่ปรึกษา/ผู้สอน']);
            return;
        }

        if ($capacity <= 0) {
            $capacity = 30;
        }

        try {
            $result = $this->clubModel->create([
                'name'             => $name,
                'code'             => $code,
                'category'         => $category,
                'teacher_name'     => $teacherName,
                'teacher_id'       => $teacherId,
                'co_teacher_name'  => $coTeacherName,
                'target_levels'    => $targetLevels,
                'capacity'         => $capacity,
                'location'         => $location,
                'meeting_day_time' => $meetingDayTime,
                'academic_year'    => $academicYear,
                'semester'         => $semester,
                'description'      => $description,
                'status'           => 'active'
            ]);

            if ($result->getInsertedCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'สร้างกิจกรรมชุมนุมเรียบร้อยแล้ว',
                    'id'      => (string) $result->getInsertedId()
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่สามารถบันทึกข้อมูลได้']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
    }

    /**
     * ดึงข้อมูลชุมนุมเดี่ยว (AJAX สำหรับแก้ไข)
     */
    public function get(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = trim($_GET['id'] ?? '');
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบ ID ชุมนุม']);
            return;
        }

        $club = $this->clubModel->findById($id);
        if ($club) {
            $club['id'] = (string) $club['_id'];
            echo json_encode(['success' => true, 'club' => $club]);
        } else {
            echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลชุมนุม']);
        }
    }

    /**
     * อัปเดตข้อมูลชุมนุม (AJAX)
     */
    public function update(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = trim($_POST['id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');
        $category = trim($_POST['category'] ?? 'ทักษะชีวิตและอาชีพ');
        $teacherName = trim($_POST['teacher_name'] ?? '');
        $teacherId = trim($_POST['teacher_id'] ?? '');
        $coTeacherName = trim($_POST['co_teacher_name'] ?? '');
        $targetLevels = $_POST['target_levels'] ?? ['all'];
        $capacity = (int) ($_POST['capacity'] ?? 30);
        $location = trim($_POST['location'] ?? '');
        $meetingDayTime = trim($_POST['meeting_day_time'] ?? '');
        $academicYear = trim($_POST['academic_year'] ?? '2569');
        $semester = trim($_POST['semester'] ?? 'all');
        $description = trim($_POST['description'] ?? '');
        $status = trim($_POST['status'] ?? 'active');

        if (empty($id) || empty($name)) {
            echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วน']);
            return;
        }

        try {
            $this->clubModel->update($id, [
                'name'             => $name,
                'code'             => $code,
                'category'         => $category,
                'teacher_name'     => $teacherName,
                'teacher_id'       => $teacherId,
                'co_teacher_name'  => $coTeacherName,
                'target_levels'    => $targetLevels,
                'capacity'         => $capacity,
                'location'         => $location,
                'meeting_day_time' => $meetingDayTime,
                'academic_year'    => $academicYear,
                'semester'         => $semester,
                'description'      => $description,
                'status'           => $status
            ]);

            echo json_encode(['success' => true, 'message' => 'บันทึกการแก้ไขชุมนุมสำเร็จ']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
    }

    /**
     * ลบชุมนุม (AJAX)
     */
    public function delete(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = trim($_POST['id'] ?? '');
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบ ID ชุมนุม']);
            return;
        }

        try {
            $result = $this->clubModel->delete($id);
            if ($result->getDeletedCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'ลบกิจกรรมชุมนุมเรียบร้อยแล้ว']);
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่พบชุมนุมที่ต้องการลบ']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
    }

    /**
     * ดึงรายชื่อนักเรียนในระดับชั้น/ห้อง พร้อมสถานะว่าสังกัดชุมนุมใดแล้วบ้าง (AJAX)
     */
    public function getAvailableStudents(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $level = trim($_GET['level'] ?? 'ป.1');
        $room = trim($_GET['room'] ?? '');
        $clubId = trim($_GET['club_id'] ?? '');
        $year = trim($_GET['year'] ?? '2569');

        try {
            $students = $this->clubMemberModel->getStudentsWithEnrollmentStatus($level, $room, $year, $clubId);
            echo json_encode([
                'success'  => true,
                'students' => $students
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการโหลดรายชื่อนักเรียน: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * นำนักเรียนเข้าชุมนุม (AJAX Bulk Add)
     */
    public function addMembers(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $clubId = trim($_POST['club_id'] ?? '');
        $studentIds = $_POST['student_ids'] ?? [];
        if (is_string($studentIds)) {
            $studentIds = json_decode($studentIds, true) ?: array_filter(explode(',', $studentIds));
        }

        if (empty($clubId) || empty($studentIds)) {
            echo json_encode(['success' => false, 'message' => 'กรุณาเลือกนักเรียนอย่างน้อย 1 คน']);
            return;
        }

        $club = $this->clubModel->findById($clubId);
        if (!$club) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลชุมนุม']);
            return;
        }

        $academicYear = $club['academic_year'] ?? '2569';
        $semester = $club['semester'] ?? 'all';
        $capacity = (int) ($club['capacity'] ?? 30);
        $currentCount = (int) ($club['enrolled_count'] ?? 0);

        // ตรวจสอบความจุ
        $availableSeats = max(0, $capacity - $currentCount);
        if ($availableSeats <= 0) {
            echo json_encode(['success' => false, 'message' => 'ชุมนุมนี้มีจำนวนสมาชิกเต็มแล้ว (' . $capacity . ' คน)']);
            return;
        }

        // นำนักเรียนเข้าชุมนุม
        $result = $this->clubMemberModel->addMembersBulk($clubId, $studentIds, $academicYear, $semester);
        
        // อัปเดตจำนวนสมาชิกล่าสุด
        $newCount = $this->clubModel->updateEnrolledCount($clubId);

        echo json_encode([
            'success'   => true,
            'message'   => "นำนักเรียนเข้าชุมนุมสำเร็จ {$result['added']} คน" . ($result['skipped'] > 0 ? " (ข้าม {$result['skipped']} คนที่มีสังกัดแล้ว)" : ""),
            'added'     => $result['added'],
            'skipped'   => $result['skipped'],
            'new_count' => $newCount,
            'capacity'  => $capacity
        ]);
    }

    /**
     * นำนักเรียนออกจากชุมนุม (AJAX)
     */
    public function removeMember(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $membershipId = trim($_POST['membership_id'] ?? '');
        $clubId = trim($_POST['club_id'] ?? '');

        if (empty($membershipId) || empty($clubId)) {
            echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วน']);
            return;
        }

        try {
            $ok = $this->clubMemberModel->removeMember($membershipId);
            if ($ok) {
                $newCount = $this->clubModel->updateEnrolledCount($clubId);
                echo json_encode([
                    'success'   => true,
                    'message'   => 'นำนักเรียนออกจากชุมนุมเรียบร้อยแล้ว',
                    'new_count' => $newCount
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่สามารถลบรายการได้']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
    }

    /**
     * นำเข้าชุมนุมตัวอย่าง
     */
    public function seedDemo(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $academicYear = trim($_POST['academic_year'] ?? '2569');
        $semester = trim($_POST['semester'] ?? 'all');

        try {
            $count = $this->clubModel->seedDefaultClubs($academicYear, $semester);
            echo json_encode([
                'success' => true,
                'message' => "นำเข้าชุมนุมตัวอย่างสำเร็จ ({$count} ชุมนุม)"
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()
            ]);
        }
    }
}
