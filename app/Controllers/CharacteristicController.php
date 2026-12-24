<?php
/**
 * EduSync - Controller: CharacteristicController
 * จัดการระบบตัวชี้วัดคุณลักษณะอันพึงประสงค์ 8 ประการ สำหรับฝ่ายวิชาการ
 * อิงตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน พ.ศ. 2551 (ฉบับปรับปรุง 2560)
 */

namespace App\Controllers;

use App\Models\CharacteristicIndicator;
use App\Models\AcademicYear;
use App\Middleware\Auth;
use Exception;

class CharacteristicController
{
    private CharacteristicIndicator $charModel;
    private AcademicYear $academicYearModel;

    public function __construct()
    {
        // กำหนดสิทธิ์ให้เฉพาะฝ่ายวิชาการและแอดมินเท่านั้น
        Auth::requireAcademicOrAdmin();

        $this->charModel = new CharacteristicIndicator();
        $this->academicYearModel = new AcademicYear();
    }

    /**
     * หน้าหลัก: จัดการตัวชี้วัดและพฤติกรรมบ่งชี้คุณลักษณะอันพึงประสงค์
     */
    public function index(): void
    {
        $characteristics = $this->charModel->getAll();
        $qualityLevels = CharacteristicIndicator::QUALITY_LEVELS;
        $currentTerm = $this->academicYearModel->getCurrent();

        $pageTitle = 'ตัวชี้วัดคุณลักษณะอันพึงประสงค์ - ฝ่ายวิชาการ';
        $content = BASE_PATH . '/views/characteristic/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * ดึงข้อมูลคุณลักษณะข้อที่ระบุ (AJAX)
     */
    public function get(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $id = trim($_GET['id'] ?? '');
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'ไม่ระบุรหัส']);
            return;
        }

        $char = $this->charModel->getById($id);
        if ($char) {
            echo json_encode(['success' => true, 'data' => $char]);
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

        $char = $this->charModel->getById($id);
        if (!$char) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลคุณลักษณะ']);
            return;
        }

        // จัดการอัปเดต indicators
        $indicators = $char['indicators'] ?? [];
        if (isset($_POST['indicator_code']) && is_array($_POST['indicator_code'])) {
            $newIndicators = [];
            foreach ($_POST['indicator_code'] as $idx => $code) {
                $code = trim($code);
                $name = trim($_POST['indicator_name'][$idx] ?? '');
                $behavior = trim($_POST['indicator_behavior'][$idx] ?? '');

                if (!empty($code) && !empty($name)) {
                    $newIndicators[] = [
                        'code'     => $code,
                        'name'     => $name,
                        'behavior' => $behavior
                    ];
                }
            }
            if (!empty($newIndicators)) {
                $indicators = $newIndicators;
            }
        }

        $updateData = [
            'target'     => $target,
            'indicators' => $indicators
        ];

        $ok = $this->charModel->update($id, $updateData);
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
            $count = $this->charModel->seedDefaults();
            echo json_encode([
                'success' => true,
                'message' => "คืนค่าตัวชี้วัดคุณลักษณะอันพึงประสงค์ 8 ข้อตามหลักสูตรแกนกลาง 2551 สำเร็จ ({$count} ข้อ)"
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()
            ]);
        }
    }
}
