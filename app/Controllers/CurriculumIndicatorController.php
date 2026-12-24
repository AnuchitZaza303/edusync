<?php
/**
 * EduSync - Controller: CurriculumIndicatorController
 * จัดการตัวชี้วัดรายวิชาตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน (ฝ่ายวิชาการ)
 * เพื่อใช้ในการกำหนดตัวชี้วัดของแต่ละวิชา และดึงไปใช้ในระบบบันทึกคะแนน (ปพ.5)
 */

namespace App\Controllers;

use App\Models\CurriculumIndicator;
use App\Models\Subject;
use App\Models\AcademicYear;
use App\Middleware\Auth;
use Exception;

class CurriculumIndicatorController
{
    private CurriculumIndicator $indicatorModel;
    private Subject $subjectModel;
    private AcademicYear $academicYearModel;

    public function __construct()
    {
        $this->indicatorModel = new CurriculumIndicator();
        $this->subjectModel = new Subject();
        $this->academicYearModel = new AcademicYear();
    }

    /**
     * หน้าหลัก: จัดการตัวชี้วัดรายวิชาตามหลักสูตร (ฝ่ายวิชาการ)
     */
    public function index(): void
    {
        Auth::requireAcademicOrAdmin();

        $selectedLevel = trim($_GET['level'] ?? 'ป.4');
        $selectedArea = trim($_GET['area'] ?? 'all');
        $selectedSubjectId = trim($_GET['subject_id'] ?? '');

        // รายการระดับชั้นทั้งหมด
        $availableLevels = ['ป.1', 'ป.2', 'ป.3', 'ป.4', 'ป.5', 'ป.6'];

        // ดึงรายวิชาทั้งหมดของระดับชั้นนี้เพื่อแสดงเป็นตัวกรอง
        $subjects = $this->subjectModel->findAll($selectedLevel);
        
        $selectedSubject = null;
        if (!empty($selectedSubjectId)) {
            $selectedSubject = $this->subjectModel->findById($selectedSubjectId);
            if ($selectedSubject) {
                $selectedArea = $selectedSubject['learning_area'] ?? 'all';
            }
        }

        // ดึงตัวชี้วัดตามตัวกรอง
        $indicators = $this->indicatorModel->findAll($selectedLevel, $selectedArea);

        // จัดกลุ่มตามกลุ่มสาระการเรียนรู้
        $groupedIndicators = [];
        foreach ($indicators as $ind) {
            $area = $ind['learning_area'] ?? 'อื่นๆ';
            $groupedIndicators[$area][] = $ind;
        }

        // สรุปจำนวนตัวชี้วัดทั้งหมด
        $totalIndicatorsCount = count($indicators);
        $totalAllLevelsCount = count($this->indicatorModel->findAll());

        $currentTerm = $this->academicYearModel->getCurrent();
        $pageTitle = 'จัดการตัวชี้วัดรายวิชาตามหลักสูตร - ฝ่ายวิชาการ';
        $content = BASE_PATH . '/views/curriculum_indicator/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * ดึงข้อมูลตัวชี้วัดข้อที่ระบุ (AJAX)
     */
    public function get(): void
    {
        Auth::requireAcademicOrAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $id = trim($_GET['id'] ?? '');
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ไม่ระบุรหัสตัวชี้วัด']);
            return;
        }

        $data = $this->indicatorModel->findById($id);
        if ($data) {
            echo json_encode(['success' => true, 'data' => $data]);
        } else {
            echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลตัวชี้วัด']);
        }
    }

    /**
     * บันทึกตัวชี้วัดใหม่ (AJAX)
     */
    public function store(): void
    {
        Auth::requireAcademicOrAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $indicatorCode = trim($_POST['indicator_code'] ?? '');
        $indicatorName = trim($_POST['indicator_name'] ?? '');
        $level = trim($_POST['level'] ?? 'ป.4');
        $learningArea = trim($_POST['learning_area'] ?? '');

        if (empty($indicatorCode) || empty($indicatorName) || empty($learningArea)) {
            echo json_encode(['success' => false, 'message' => 'กรุณากรอกรหัสตัวชี้วัด ชื่อตัวชี้วัด และกลุ่มสาระการเรียนรู้ให้ครบถ้วน']);
            return;
        }

        $data = [
            'indicator_code' => $indicatorCode,
            'indicator_name' => $indicatorName,
            'level'          => $level,
            'learning_area'  => $learningArea,
            'subject_code'   => trim($_POST['subject_code'] ?? ''),
            'subject_name'   => trim($_POST['subject_name'] ?? ''),
            'standard_code'  => trim($_POST['standard_code'] ?? ''),
            'standard_name'  => trim($_POST['standard_name'] ?? ''),
            'description'    => trim($_POST['description'] ?? ''),
            'default_score'  => (float) ($_POST['default_score'] ?? 20),
            'order'          => (int) ($_POST['order'] ?? 1)
        ];

        try {
            $newId = $this->indicatorModel->create($data);
            echo json_encode([
                'success' => true, 
                'message' => 'เพิ่มตัวชี้วัดตามหลักสูตรสำเร็จ',
                'id' => $newId
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
    }

    /**
     * อัปเดตตัวชี้วัด (AJAX)
     */
    public function update(): void
    {
        Auth::requireAcademicOrAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $id = trim($_POST['id'] ?? '');
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ไม่ระบุรหัสตัวชี้วัด']);
            return;
        }

        $data = [
            'indicator_code' => trim($_POST['indicator_code'] ?? ''),
            'indicator_name' => trim($_POST['indicator_name'] ?? ''),
            'level'          => trim($_POST['level'] ?? ''),
            'learning_area'  => trim($_POST['learning_area'] ?? ''),
            'subject_code'   => trim($_POST['subject_code'] ?? ''),
            'subject_name'   => trim($_POST['subject_name'] ?? ''),
            'standard_code'  => trim($_POST['standard_code'] ?? ''),
            'standard_name'  => trim($_POST['standard_name'] ?? ''),
            'description'    => trim($_POST['description'] ?? ''),
            'default_score'  => (float) ($_POST['default_score'] ?? 20),
            'order'          => (int) ($_POST['order'] ?? 1)
        ];

        try {
            $ok = $this->indicatorModel->update($id, $data);
            if ($ok) {
                echo json_encode(['success' => true, 'message' => 'ปรับปรุงข้อมูลตัวชี้วัดสำเร็จ']);
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่มีการเปลี่ยนแปลงหรือเกิดข้อผิดพลาด']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
    }

    /**
     * ลบตัวชี้วัด (AJAX)
     */
    public function delete(): void
    {
        Auth::requireAcademicOrAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $id = trim($_POST['id'] ?? '');
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ไม่ระบุรหัส']);
            return;
        }

        try {
            $ok = $this->indicatorModel->delete($id);
            if ($ok) {
                echo json_encode(['success' => true, 'message' => 'ลบตัวชี้วัดเรียบร้อยแล้ว']);
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่สามารถลบตัวชี้วัดได้']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
    }

    /**
     * คืนค่า/นำเข้าตัวชี้วัดมาตรฐานตามหลักสูตรแกนกลาง (AJAX)
     */
    public function seedDefaults(): void
    {
        Auth::requireAcademicOrAdmin();
        header('Content-Type: application/json; charset=utf-8');

        try {
            $count = $this->indicatorModel->seedDefaults();
            echo json_encode([
                'success' => true,
                'message' => "นำเข้าตัวชี้วัดมาตรฐานหลักสูตรแกนกลาง 2551 สำเร็จ ({$count} รายการ)"
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
    }

    /**
     * API ดึงตัวชี้วัดสำหรับครูผู้สอนเพื่อใช้ใน ปพ.5 (AJAX Accessible for Teachers)
     */
    public function getBySubjectAjax(): void
    {
        Auth::requireLogin();
        header('Content-Type: application/json; charset=utf-8');

        $subjectId = trim($_GET['subject_id'] ?? '');
        $level = trim($_GET['level'] ?? '');
        $learningArea = trim($_GET['area'] ?? '');

        $subject = null;
        if (!empty($subjectId)) {
            $subject = $this->subjectModel->findById($subjectId);
        }

        if ($subject) {
            $indicators = $this->indicatorModel->getBySubject($subject);
        } elseif (!empty($level) && !empty($learningArea)) {
            $indicators = $this->indicatorModel->getByLevelAndArea($level, $learningArea);
        } else {
            echo json_encode(['success' => false, 'message' => 'ไม่ระบุข้อมูลรายวิชาหรือระดับชั้น']);
            return;
        }

        // จัดรูปแบบให้พร้อมใช้งานสำหรับครู
        $formatted = [];
        foreach ($indicators as $ind) {
            $formatted[] = [
                'id'             => (string) $ind['_id'],
                'indicator_code' => $ind['indicator_code'] ?? '',
                'indicator_name' => $ind['indicator_name'] ?? '',
                'standard_code'  => $ind['standard_code'] ?? '',
                'standard_name'  => $ind['standard_name'] ?? '',
                'default_score'  => (float) ($ind['default_score'] ?? 20)
            ];
        }

        echo json_encode([
            'success'    => true,
            'subject'    => $subject,
            'indicators' => $formatted,
            'count'      => count($formatted)
        ]);
    }
}
