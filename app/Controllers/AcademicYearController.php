<?php
/**
 * EduSync - Controller: AcademicYear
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


class AcademicYearController
{
    private AcademicYear $academicYearModel;

    public function __construct()
    {
        // บังคับให้เป็น Admin หรือฝ่ายวิชาการ เท่านั้นที่เข้าถึงได้
        Auth::requireAcademicOrAdmin();
        $this->academicYearModel = new AcademicYear();
    }

    /**
     * หน้าหลักจัดการปีการศึกษา
     */
    public function index()
    {
        $years = $this->academicYearModel->findAll();
        $pageTitle = 'จัดการปีการศึกษา - EduSync';
        $content = BASE_PATH . '/views/academic_year/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * สร้างปีการศึกษาใหม่
     */
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $year = trim($_POST['year'] ?? '');
            $semester = trim($_POST['semester'] ?? '');
            $start_date = trim($_POST['start_date'] ?? '');
            $end_date = trim($_POST['end_date'] ?? '');

            if (empty($year) || empty($semester) || empty($start_date) || empty($end_date)) {
                $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
            } else {
                try {
                    $this->academicYearModel->create([
                        'year' => $year,
                        'semester' => $semester,
                        'start_date' => $start_date,
                        'end_date' => $end_date
                    ]);
                    $_SESSION['success'] = 'เพิ่มข้อมูลปีการศึกษาเรียบร้อยแล้ว';
                } catch (\Throwable $e) {
                    error_log('AcademicYearController::store error: ' . $e->getMessage());
                    $_SESSION['error'] = 'เกิดข้อผิดพลาดในการเพิ่มข้อมูลปีการศึกษา';
                }
            }
        }
        header('Location: ' . BASE_URL . '/academic-year');
        exit;
    }

    /**
     * อัปเดตปีการศึกษา
     */
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = trim($_POST['id'] ?? '');
            $year = trim($_POST['year'] ?? '');
            $semester = trim($_POST['semester'] ?? '');
            $start_date = trim($_POST['start_date'] ?? '');
            $end_date = trim($_POST['end_date'] ?? '');

            if (empty($id) || empty($year) || empty($semester) || empty($start_date) || empty($end_date)) {
                $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
            } else {
                try {
                    $this->academicYearModel->update($id, [
                        'year' => $year,
                        'semester' => $semester,
                        'start_date' => $start_date,
                        'end_date' => $end_date
                    ]);
                    $_SESSION['success'] = 'อัปเดตข้อมูลปีการศึกษาเรียบร้อยแล้ว';
                } catch (\Throwable $e) {
                    error_log('AcademicYearController::update error: ' . $e->getMessage());
                    $_SESSION['error'] = 'เกิดข้อผิดพลาดในการอัปเดตข้อมูลปีการศึกษา';
                }
            }
        }
        header('Location: ' . BASE_URL . '/academic-year');
        exit;
    }

    /**
     * ตั้งเป็นเทอมปัจจุบัน
     */
    public function set_current()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['id'] ?? '';
            
            if (!empty($id)) {
                try {
                    $this->academicYearModel->setCurrent($id);
                    $_SESSION['success'] = 'ตั้งค่าปีการศึกษาปัจจุบันเรียบร้อยแล้ว';
                } catch (\Throwable $e) {
                    error_log('AcademicYearController::set_current error: ' . $e->getMessage());
                    $_SESSION['error'] = 'เกิดข้อผิดพลาดในการตั้งค่าปีการศึกษาปัจจุบัน';
                }
            } else {
                $_SESSION['error'] = 'ไม่พบรหัสอ้างอิงปีการศึกษา';
            }
        }
        header('Location: ' . BASE_URL . '/academic-year');
        exit;
    }

    /**
     * ลบปีการศึกษา
     */
    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['id'] ?? '';
            
            if (!empty($id)) {
                try {
                    $this->academicYearModel->delete($id);
                    $_SESSION['success'] = 'ลบข้อมูลปีการศึกษาเรียบร้อยแล้ว';
                } catch (\Throwable $e) {
                    error_log('AcademicYearController::delete error: ' . $e->getMessage());
                    $_SESSION['error'] = 'เกิดข้อผิดพลาดในการลบข้อมูลปีการศึกษา';
                }
            } else {
                $_SESSION['error'] = 'ไม่พบรหัสอ้างอิงเพื่อลบ';
            }
        }
        header('Location: ' . BASE_URL . '/academic-year');
        exit;
    }
}
