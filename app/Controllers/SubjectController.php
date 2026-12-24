<?php
/**
 * EduSync - Controller: Subject (โครงสร้างรายวิชา)
 * จัดการข้อมูลโครงสร้างหลักสูตรและรายวิชา
 */

namespace App\Controllers;

use App\Models\Subject;
use App\Models\Classroom;
use App\Models\AcademicYear;
use App\Middleware\Auth;
use Exception;

class SubjectController
{
    private Subject $subjectModel;
    private Classroom $classroomModel;
    private AcademicYear $academicYearModel;

    public function __construct()
    {
        // กำหนดให้เฉพาะฝ่ายวิชาการและแอดมินเท่านั้นที่เข้าถึงได้
        Auth::requireAcademicOrAdmin();

        $this->subjectModel = new Subject();
        $this->classroomModel = new Classroom();
        $this->academicYearModel = new AcademicYear();
    }

    /**
     * หน้าแสดงโครงสร้างรายวิชา
     */
    public function index(): void
    {
        $academicYears = $this->academicYearModel->findAll();
        $currentTerm = $this->academicYearModel->getCurrent();

        // ค่าปีการศึกษาและภาคเรียนที่เลือก (โครงสร้างรายวิชาใช้ทั้งเทอม 1 และ 2 เป็นค่าเริ่มต้นหลัก)
        $selectedYear = trim($_GET['year'] ?? ($currentTerm['year'] ?? '2569'));
        $selectedSemester = trim($_GET['semester'] ?? 'all');

        $selectedLevel = trim($_GET['level'] ?? 'ป.1');
        if (empty($selectedLevel)) {
            $selectedLevel = 'all';
        }

        // ดึงระดับชั้นทั้งหมดที่มีในระบบ หรือระดับชั้นมาตรฐาน
        $classrooms = $this->classroomModel->findAll();
        $levels = [];
        foreach ($classrooms as $c) {
            if (!empty($c['level']) && !in_array($c['level'], $levels)) {
                $levels[] = $c['level'];
            }
        }
        if (empty($levels)) {
            $levels = ['อ.2', 'อ.3', 'ป.1', 'ป.2', 'ป.3', 'ป.4', 'ป.5', 'ป.6'];
        }

        $subjects = $this->subjectModel->findAll(
            $selectedLevel === 'all' ? null : $selectedLevel,
            $selectedYear === 'all' ? null : $selectedYear,
            $selectedSemester === 'all' ? null : $selectedSemester
        );

        $summary = $this->subjectModel->getSummary(
            $selectedLevel === 'all' ? null : $selectedLevel,
            $selectedYear === 'all' ? null : $selectedYear,
            $selectedSemester === 'all' ? null : $selectedSemester
        );

        $learningAreas = Subject::LEARNING_AREAS;

        $pageTitle = 'โครงสร้างรายวิชา - EduSync';
        $content = BASE_PATH . '/views/subject/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * ดึงข้อมูลรายวิชาเดี่ยว (AJAX สำหรับแก้ไข)
     */
    public function get(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $id = $_GET['id'] ?? '';
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบ ID รายวิชา']);
            return;
        }

        $subject = $this->subjectModel->findById($id);
        if ($subject) {
            $subject['id'] = (string) $subject['_id'];
            unset($subject['_id']);
            echo json_encode(['success' => true, 'subject' => $subject]);
        } else {
            echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลรายวิชา']);
        }
    }

    /**
     * บันทึกรายวิชาใหม่
     */
    public function store(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $code = trim($_POST['code'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $level = trim($_POST['level'] ?? 'ป.1');
        $academicYear = trim($_POST['academic_year'] ?? '2569');
        $semester = trim($_POST['semester'] ?? 'all');
        if (empty($semester)) $semester = 'all';
        $learningArea = trim($_POST['learning_area'] ?? '');
        $type = trim($_POST['type'] ?? Subject::TYPE_BASIC);
        $hours = (int) ($_POST['hours_per_year'] ?? 0);
        $credits = (float) ($_POST['credits'] ?? 1.0);
        $ratioMidterm = (int) ($_POST['ratio_midterm'] ?? 70);
        $ratioFinal = (int) ($_POST['ratio_final'] ?? 30);
        $order = (int) ($_POST['order'] ?? 1);
        $desc = trim($_POST['description'] ?? '');

        if (empty($code) || empty($name) || empty($level)) {
            echo json_encode(['success' => false, 'message' => 'กรุณากรอกรหัสวิชา ชื่อวิชา และระดับชั้นให้ครบถ้วน']);
            return;
        }

        // ตรวจสอบรหัสวิชาซ้ำในระดับชั้นและปีการศึกษาเดียวกัน
        $existing = $this->subjectModel->findByCodeAndLevel($code, $level, $academicYear, $semester);
        if ($existing) {
            $semText = ($semester === 'all') ? 'ใช้ทั้งเทอม 1 และ 2' : "ภาคเรียนที่ {$semester}";
            echo json_encode(['success' => false, 'message' => "รหัสวิชา {$code} ในระดับชั้น {$level} ปีการศึกษา {$academicYear} ({$semText}) มีอยู่ในระบบแล้ว"]);
            return;
        }

        try {
            $result = $this->subjectModel->create([
                'code'           => $code,
                'name'           => $name,
                'level'          => $level,
                'academic_year'  => $academicYear,
                'semester'       => $semester,
                'learning_area'  => $learningArea,
                'type'           => $type,
                'hours_per_year' => $hours,
                'credits'        => $credits,
                'ratio_midterm'  => $ratioMidterm,
                'ratio_final'    => $ratioFinal,
                'order'          => $order,
                'description'    => $desc
            ]);

            if ($result->getInsertedCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'เพิ่มรายวิชาสำเร็จ']);
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่สามารถเพิ่มรายวิชาได้']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
    }

    /**
     * อัปเดตรายวิชา
     */
    public function update(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = $_POST['id'] ?? '';
        $code = trim($_POST['code'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $level = trim($_POST['level'] ?? 'ป.1');
        $academicYear = trim($_POST['academic_year'] ?? '2569');
        $semester = trim($_POST['semester'] ?? 'all');
        if (empty($semester)) $semester = 'all';
        $learningArea = trim($_POST['learning_area'] ?? '');
        $type = trim($_POST['type'] ?? Subject::TYPE_BASIC);
        $hours = (int) ($_POST['hours_per_year'] ?? 0);
        $credits = (float) ($_POST['credits'] ?? 1.0);
        $ratioMidterm = (int) ($_POST['ratio_midterm'] ?? 70);
        $ratioFinal = (int) ($_POST['ratio_final'] ?? 30);
        $order = (int) ($_POST['order'] ?? 1);
        $desc = trim($_POST['description'] ?? '');

        if (empty($id) || empty($code) || empty($name)) {
            echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วน']);
            return;
        }

        try {
            $result = $this->subjectModel->update($id, [
                'code'           => $code,
                'name'           => $name,
                'level'          => $level,
                'academic_year'  => $academicYear,
                'semester'       => $semester,
                'learning_area'  => $learningArea,
                'type'           => $type,
                'hours_per_year' => $hours,
                'credits'        => $credits,
                'ratio_midterm'  => $ratioMidterm,
                'ratio_final'    => $ratioFinal,
                'order'          => $order,
                'description'    => $desc
            ]);

            echo json_encode(['success' => true, 'message' => 'บันทึกการแก้ไขสำเร็จ']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
    }

    /**
     * ลบรายวิชา
     */
    public function delete(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = $_POST['id'] ?? '';
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบ ID รายวิชา']);
            return;
        }

        try {
            $result = $this->subjectModel->delete($id);
            if ($result->getDeletedCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'ลบรายวิชาสำเร็จ']);
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่พบรายวิชาที่ต้องการลบ']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
    }

    /**
     * นำเข้า/รีเซ็ตโครงสร้างหลักสูตรแกนกลาง 2551 (ฉบับปรับปรุง 2560) ตามปีการศึกษา
     */
    public function seedCurriculum(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $academicYear = trim($_POST['academic_year'] ?? '2569');
        $semester = trim($_POST['semester'] ?? 'all');
        $forceReset = isset($_POST['force_reset']) && $_POST['force_reset'] === '1';

        $semText = ($semester === 'all') ? 'ใช้ทั้งเทอม 1 และ 2' : "ภาคเรียนที่ {$semester}";

        try {
            $count = $this->subjectModel->seedCoreCurriculum($academicYear, $semester, $forceReset);
            echo json_encode([
                'success' => true,
                'message' => $forceReset 
                    ? "รีเซ็ตและนำเข้าโครงสร้างหลักสูตรแกนกลาง 2551 ปีการศึกษา {$academicYear} ({$semText}) สำเร็จ ทั้งหมด {$count} รายการ"
                    : "นำเข้าโครงสร้างรายวิชาหลักสูตรแกนกลาง 2551 ปีการศึกษา {$academicYear} ({$semText}) สำเร็จ (เพิ่มใหม่ {$count} รายการ)"
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการนำเข้า: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * คัดลอกโครงสร้างรายวิชาจากปีการศึกษาหนึ่งไปยังอีกปีการศึกษาหนึ่ง
     */
    public function copyCurriculum(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $sourceYear = trim($_POST['source_year'] ?? '');
        $sourceSemester = trim($_POST['source_semester'] ?? 'all');
        $targetYear = trim($_POST['target_year'] ?? '');
        $targetSemester = trim($_POST['target_semester'] ?? 'all');
        $overwrite = isset($_POST['overwrite']) && $_POST['overwrite'] === '1';

        if (empty($sourceYear) || empty($targetYear)) {
            echo json_encode(['success' => false, 'message' => 'กรุณาระบุปีการศึกษาต้นทางและปลายทาง']);
            return;
        }

        if ($sourceYear === $targetYear && $sourceSemester === $targetSemester) {
            echo json_encode(['success' => false, 'message' => 'ปีการศึกษาและภาคเรียนต้นทางกับปลายทางต้องไม่ซ้ำกัน']);
            return;
        }

        try {
            $count = $this->subjectModel->copyCurriculum($sourceYear, $sourceSemester, $targetYear, $targetSemester, $overwrite);
            echo json_encode([
                'success' => true,
                'message' => "คัดลอกโครงสร้างรายวิชาจากปี {$sourceYear} ไปยังปี {$targetYear} สำเร็จ (ทั้งหมด {$count} รายการ)"
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()
            ]);
        }
    }
}

