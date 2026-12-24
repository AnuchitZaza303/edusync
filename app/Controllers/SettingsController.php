<?php
/**
 * EduSync - Controller: SettingsController
 * จัดการหน้าตั้งค่าระบบ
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
use App\Models\SystemUpdater;
use App\Models\CustomHoliday;
use App\Models\User;
use App\Helpers\ThaiHolidayHelper;
use App\Helpers\ClassroomAdminTermHelper;
use App\Middleware\Auth;


class SettingsController
{
    private function isUpdateAjaxRequest(): bool
    {
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
        $url = (string)($_GET['url'] ?? '');
        return (bool)preg_match('#settings/update-(status|notify|check|progress|save-config|apply|rollback|delete-snapshot)#', $uri . ' ' . $url);
    }

    public function __construct()
    {
        // ต้อง Login ก่อนถึงจะเข้าได้
        if (!Auth::isLoggedIn()) {
            if ($this->isUpdateAjaxRequest()) {
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                http_response_code(401);
                echo json_encode(['status' => false, 'message' => 'กรุณาเข้าสู่ระบบก่อน'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        // เฉพาะ Admin เท่านั้นที่เข้าถึงหน้านี้ได้
        if (!Auth::isAdmin()) {
            if ($this->isUpdateAjaxRequest()) {
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                http_response_code(403);
                echo json_encode(['status' => false, 'message' => 'เฉพาะผู้ดูแลระบบเท่านั้น'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header('Location: ' . BASE_URL . '/');
            exit;
        }
    }

    public function index(): void
    {
        $settings = SystemSetting::getAll();
        
        $customHolidayModel = new CustomHoliday();
        // Get holidays for the current year
        $year = (int)date('Y');
        $customHolidays = $customHolidayModel->getHolidays($year);

        $systemUpdateData = (new SystemUpdater())->getOverviewData();
        
        $pageTitle = 'ตั้งค่าระบบ';
        $content = BASE_PATH . '/views/settings/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    public function updateGeneral(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/settings?tab=general');
            exit;
        }

        $data = [
            'app_name' => trim($_POST['app_name'] ?? ''),
            'app_name_th' => trim($_POST['app_name_th'] ?? ''),
            'app_description' => trim($_POST['app_description'] ?? ''),
            'footer_text' => trim($_POST['footer_text'] ?? '')
        ];

        // Handle File Upload for Logo
        if (isset($_FILES['app_logo']) && $_FILES['app_logo']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml', 'image/webp'];
            $maxSize = 2 * 1024 * 1024; // 2MB
            
            $fileType = $_FILES['app_logo']['type'];
            // Fallback for some browsers not sending correct MIME
            if (empty($fileType)) {
                $ext = strtolower(pathinfo($_FILES['app_logo']['name'], PATHINFO_EXTENSION));
                $mimeTypes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'svg' => 'image/svg+xml', 'webp' => 'image/webp'];
                $fileType = $mimeTypes[$ext] ?? '';
            }

            if (in_array($fileType, $allowedTypes) && $_FILES['app_logo']['size'] <= $maxSize) {
                $uploadDir = BASE_PATH . '/assets/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                // Ensure writable
                chmod($uploadDir, 0777);

                $ext = pathinfo($_FILES['app_logo']['name'], PATHINFO_EXTENSION);
                $filename = 'logo_' . time() . '.' . $ext;
                $targetPath = $uploadDir . $filename;

                if (move_uploaded_file($_FILES['app_logo']['tmp_name'], $targetPath)) {
                    $data['app_logo'] = '/assets/uploads/' . $filename;
                } else {
                    $_SESSION['error'] = 'ไม่สามารถย้ายไฟล์ที่อัปโหลดไปยังโฟลเดอร์ปลายทางได้ (Permission denied?)';
                    header('Location: ' . BASE_URL . '/settings?tab=general');
                    exit;
                }
            } else {
                $_SESSION['error'] = 'ไฟล์ไม่ถูกต้อง: ประเภทไฟล์ (' . $fileType . '), ขนาด (' . round($_FILES['app_logo']['size']/1024) . ' KB). รองรับเฉพาะ PNG, JPG, SVG ไม่เกิน 2MB';
                header('Location: ' . BASE_URL . '/settings?tab=general');
                exit;
            }
        } elseif (isset($_FILES['app_logo']) && $_FILES['app_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการอัปโหลดไฟล์ (Error Code: ' . $_FILES['app_logo']['error'] . ')';
            header('Location: ' . BASE_URL . '/settings?tab=general');
            exit;
        }

        if (SystemSetting::updateGeneral($data)) {
            $_SESSION['success'] = 'บันทึกการตั้งค่าระบบเรียบร้อยแล้ว';
        } else {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
        }

        header('Location: ' . BASE_URL . '/settings?tab=general');
        exit;
    }

    public function updateSchoolInfo(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/settings?tab=school');
            exit;
        }

        $data = [
            'school_name' => trim($_POST['school_name'] ?? ''),
            'school_subdistrict' => trim($_POST['school_subdistrict'] ?? ''),
            'school_district' => trim($_POST['school_district'] ?? ''),
            'school_province' => trim($_POST['school_province'] ?? ''),
            'school_affiliation' => trim($_POST['school_affiliation'] ?? ''),
            'director_name' => trim($_POST['director_name'] ?? ''),
            'director_position' => trim($_POST['director_position'] ?? ''),
            'director_acting' => isset($_POST['director_acting']) ? '1' : '0',
            'director_acting_position' => trim($_POST['director_acting_position'] ?? ''),
            'health_head_name' => trim($_POST['health_head_name'] ?? ''),
            'health_head_position' => trim($_POST['health_head_position'] ?? ''),
            'academic_head_name' => trim($_POST['academic_head_name'] ?? ''),
            'academic_head_position' => trim($_POST['academic_head_position'] ?? ''),
            'approved_date' => trim($_POST['approved_date'] ?? '')
        ];

        // Handle File Upload for School Logo
        if (isset($_FILES['school_logo']) && $_FILES['school_logo']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml', 'image/webp'];
            $maxSize = 2 * 1024 * 1024; // 2MB
            
            $fileType = $_FILES['school_logo']['type'];
            if (empty($fileType)) {
                $ext = strtolower(pathinfo($_FILES['school_logo']['name'], PATHINFO_EXTENSION));
                $mimeTypes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'svg' => 'image/svg+xml', 'webp' => 'image/webp'];
                $fileType = $mimeTypes[$ext] ?? '';
            }

            if (in_array($fileType, $allowedTypes) && $_FILES['school_logo']['size'] <= $maxSize) {
                $uploadDir = BASE_PATH . '/assets/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                chmod($uploadDir, 0777);

                $ext = pathinfo($_FILES['school_logo']['name'], PATHINFO_EXTENSION);
                $filename = 'school_logo_' . time() . '.' . $ext;
                $targetPath = $uploadDir . $filename;

                if (move_uploaded_file($_FILES['school_logo']['tmp_name'], $targetPath)) {
                    $data['school_logo'] = '/assets/uploads/' . $filename;
                } else {
                    $_SESSION['error'] = 'ไม่สามารถย้ายไฟล์โลโก้โรงเรียนได้ (Permission denied?)';
                    header('Location: ' . BASE_URL . '/settings?tab=school');
                    exit;
                }
            } else {
                $_SESSION['error'] = 'ไฟล์โลโก้โรงเรียนไม่ถูกต้อง รองรับเฉพาะ PNG, JPG, SVG ไม่เกิน 2MB';
                header('Location: ' . BASE_URL . '/settings?tab=school');
                exit;
            }
        } elseif (isset($_FILES['school_logo']) && $_FILES['school_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการอัปโหลดไฟล์โลโก้โรงเรียน';
            header('Location: ' . BASE_URL . '/settings?tab=school');
            exit;
        }

        if (SystemSetting::updateSchoolInfo($data)) {
            $_SESSION['success'] = 'บันทึกข้อมูลพื้นฐานของโรงเรียนเรียบร้อยแล้ว';
        } else {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
        }

        header('Location: ' . BASE_URL . '/settings?tab=school');
        exit;
    }

    public function addHoliday(): void
    {
        if (!Auth::isAdmin()) {
            header('Location: ' . BASE_URL . '/');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/settings?tab=holidays');
            exit;
        }

        $date = trim($_POST['holiday_date'] ?? '');
        $name = trim($_POST['holiday_name'] ?? '');

        if ($date && $name) {
            $customHolidayModel = new CustomHoliday();
            $customHolidayModel->addHoliday($date, $name);
            $_SESSION['success'] = 'เพิ่มวันหยุดพิเศษเรียบร้อยแล้ว';
        } else {
            $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
        }

        header('Location: ' . BASE_URL . '/settings?tab=holidays');
        exit;
    }

    public function removeHoliday(): void
    {
        if (!Auth::isAdmin()) {
            header('Location: ' . BASE_URL . '/');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/settings?tab=holidays');
            exit;
        }

        $date = trim($_POST['holiday_date'] ?? '');
        if ($date) {
            $customHolidayModel = new CustomHoliday();
            $customHolidayModel->removeHoliday($date);
            $_SESSION['success'] = 'ลบวันหยุดพิเศษเรียบร้อยแล้ว';
        } else {
            $_SESSION['error'] = 'ไม่พบวันที่ที่ต้องการลบ';
        }

        header('Location: ' . BASE_URL . '/settings?tab=holidays');
        exit;
    }

    // ============================================================
    // ระบบตรวจสอบและอัปเดตระบบจาก GitHub (Admin Only)
    // ============================================================

    private function guardSystemUpdateRequest(bool $requirePost = false): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        if (!Auth::isAdmin()) {
            http_response_code(403);
            echo json_encode(['status' => false, 'message' => 'เฉพาะผู้ดูแลระบบเท่านั้น'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($requirePost) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['status' => false, 'message' => 'รองรับเฉพาะคำขอแบบ POST เท่านั้น'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
            if (!ClassroomAdminTermHelper::verifyCsrfToken(is_string($token) ? $token : null)) {
                http_response_code(403);
                echo json_encode(['status' => false, 'message' => 'เซสชันหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าเว็บแล้วลองใหม่'], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }

    public function ajaxSystemUpdateStatus(): void
    {
        $this->guardSystemUpdateRequest(false);
        $updater = new SystemUpdater();
        echo json_encode([
            'status' => true,
            'data'   => $updater->getOverviewData(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function ajaxSystemUpdateNotify(): void
    {
        $this->guardSystemUpdateRequest(false);
        $updater = new SystemUpdater();
        $force   = !empty($_GET['force']) && $_GET['force'] !== '0';
        $res     = $updater->checkForUpdatesNotification($force);
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function ajaxSystemUpdateCheck(): void
    {
        $this->guardSystemUpdateRequest(false);
        $updater = new SystemUpdater();
        $updater->clearCheckCache();
        $ref = isset($_GET['ref']) ? trim((string)$_GET['ref']) : null;
        $res = $updater->checkForUpdates($ref);
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function ajaxSystemUpdateProgress(): void
    {
        $this->guardSystemUpdateRequest(false);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $updater = new SystemUpdater();
        $jobId   = trim((string)($_GET['job_id'] ?? ''));
        $res     = $updater->getProgress($jobId);
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function ajaxSystemUpdateSaveConfig(): void
    {
        $this->guardSystemUpdateRequest(true);
        $updater = new SystemUpdater();
        $res     = $updater->saveConfig($_POST);
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function ajaxSystemUpdateApply(): void
    {
        $this->guardSystemUpdateRequest(true);
        $updater = new SystemUpdater();
        $ref     = isset($_POST['ref']) ? trim((string)$_POST['ref']) : null;
        $jobId   = isset($_POST['job_id']) ? trim((string)$_POST['job_id']) : null;
        $user    = Auth::user();
        $actor   = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        if ($actor === '') {
            $actor = (string)($user['username'] ?? 'Admin');
        }

        // ปลดล็อก Session ก่อนเริ่มดาวน์โหลด/ติดตั้ง เพื่อให้ endpoint update-progress อ่าน % พร้อมกันแบบเรียลไทม์
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        try {
            $res = $updater->applyUpdate($ref, $actor, $jobId);
        } catch (\Throwable $e) {
            error_log('SystemUpdater applyUpdate error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status'  => false,
                'message' => 'เกิดข้อผิดพลาดระหว่างอัปเดตระบบ กรุณาตรวจสอบ php_errors.log',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function ajaxSystemUpdateRollback(): void
    {
        $this->guardSystemUpdateRequest(true);
        $updater    = new SystemUpdater();
        $snapshotId = trim((string)($_POST['snapshot_id'] ?? ''));
        $jobId      = isset($_POST['job_id']) ? trim((string)$_POST['job_id']) : null;
        $user       = Auth::user();
        $actor      = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        if ($actor === '') {
            $actor = (string)($user['username'] ?? 'Admin');
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        try {
            $res = $updater->rollbackSnapshot($snapshotId, $actor, $jobId);
        } catch (\Throwable $e) {
            error_log('SystemUpdater rollback error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'status'  => false,
                'message' => 'เกิดข้อผิดพลาดระหว่างย้อนกลับระบบ กรุณาตรวจสอบ php_errors.log',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function ajaxSystemUpdateDeleteSnapshot(): void
    {
        $this->guardSystemUpdateRequest(true);
        $updater    = new SystemUpdater();
        $snapshotId = trim((string)($_POST['snapshot_id'] ?? ''));
        $res        = $updater->deleteSnapshot($snapshotId);
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

