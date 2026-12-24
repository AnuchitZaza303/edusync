<?php
/**
 * EduSync - Controller: ReadingAnalysisController
 * จัดการระบบตัวชี้วัดการอ่าน คิดวิเคราะห์ และเขียน สำหรับฝ่ายวิชาการ
 * อิงตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน พ.ศ. 2551 (ฉบับปรับปรุง 2560)
 */

namespace App\Controllers;

use App\Models\ReadingAnalysisIndicator;
use App\Models\AcademicYear;
use App\Middleware\Auth;
use Exception;

class ReadingAnalysisController
{
    private ReadingAnalysisIndicator $indicatorModel;
    private AcademicYear $academicYearModel;

    public function __construct()
    {
        // กำหนดสิทธิ์ให้เฉพาะฝ่ายวิชาการและแอดมินเท่านั้น
        Auth::requireAcademicOrAdmin();

        $this->indicatorModel = new ReadingAnalysisIndicator();
        $this->academicYearModel = new AcademicYear();
    }

    /**
     * หน้าหลัก: จัดการตัวชี้วัดการอ่าน คิดวิเคราะห์ และเขียน
     */
    public function index(): void
    {
        $indicators = $this->indicatorModel->getAll();
        $qualityLevels = ReadingAnalysisIndicator::QUALITY_LEVELS;
        $currentTerm = $this->academicYearModel->getCurrent();

        $pageTitle = 'ตัวชี้วัดการอ่าน คิดวิเคราะห์ และเขียน - ฝ่ายวิชาการ';
        $content = BASE_PATH . '/views/reading_analysis/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * ดึงข้อมูลตัวชี้วัดข้อที่ระบุ (AJAX)
     */
    public function get(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = trim($_GET['id'] ?? '');
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ไม่ระบุรหัส']);
            return;
        }

        $item = $this->indicatorModel->getById($id);
        if ($item) {
            echo json_encode(['success' => true, 'data' => $item]);
        } else {
            echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูล']);
        }
    }

    /**
     * อัปเดตข้อมูลเป้าหมายหรือพฤติกรรมบ่งชี้ (AJAX)
     */
    public function update(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = trim($_POST['id'] ?? '');
        $target = trim($_POST['target'] ?? '');

        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วน']);
            return;
        }

        $item = $this->indicatorModel->getById($id);
        if (!$item) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลตัวชี้วัด']);
            return;
        }

        // จัดการอัปเดต sub-indicators
        $subIndicators = $item['indicators'] ?? [];
        if (isset($_POST['indicator_code']) && is_array($_POST['indicator_code'])) {
            $newSubs = [];
            foreach ($_POST['indicator_code'] as $idx => $code) {
                $code = trim($code);
                $name = trim($_POST['indicator_name'][$idx] ?? '');
                $behavior = trim($_POST['indicator_behavior'][$idx] ?? '');

                if (!empty($code) && !empty($name)) {
                    $newSubs[] = [
                        'code'     => $code,
                        'name'     => $name,
                        'behavior' => $behavior
                    ];
                }
            }
            if (!empty($newSubs)) {
                $subIndicators = $newSubs;
            }
        }

        $updateData = [
            'target'     => $target,
            'indicators' => $subIndicators
        ];

        $ok = $this->indicatorModel->update($id, $updateData);
        if ($ok) {
            echo json_encode([
                'success' => true,
                'message' => 'บันทึกการปรับปรุงตัวชี้วัดเรียบร้อยแล้ว'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'ไม่มีการเปลี่ยนแปลงหรือเกิดข้อผิดพลาด'
            ]);
        }
    }

    /**
     * คืนค่าตัวชี้วัดเป็นค่ามาตรฐานตามหลักสูตรแกนกลาง 2551 (ฉบับปรับปรุง 2560) (AJAX)
     */
    public function seedDefaults(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $count = $this->indicatorModel->seedDefaults();
            echo json_encode([
                'success' => true,
                'message' => "คืนค่าตัวชี้วัดการอ่าน คิดวิเคราะห์ และเขียน ตามหลักสูตรแกนกลาง 2551 สำเร็จ ({$count} ข้อ)"
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()
            ]);
        }
    }
}
