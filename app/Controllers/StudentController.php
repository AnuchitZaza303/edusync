<?php
/**
 * EduSync - Controller: StudentController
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


class StudentController
{
    private Student $studentModel;

    public function __construct()
    {
        Auth::requireAcademicOrAdmin();
        $this->studentModel = new Student();
    }

    /**
     * หน้าหลักจัดการนักเรียน
     */
    public function index()
    {
        $students = $this->studentModel->findAll();
        $pageTitle = 'จัดการนักเรียน - EduSync';
        $content = BASE_PATH . '/views/student/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * นำเข้าข้อมูลนักเรียนจากไฟล์ CSV
     */
    public function importCsv()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
            $file = $_FILES['csv_file'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการอัปโหลดไฟล์';
                header('Location: ' . BASE_URL . '/student');
                exit;
            }

            $mimes = ['text/csv', 'application/vnd.ms-excel', 'text/plain'];
            if (!in_array($file['type'], $mimes) && strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
                $_SESSION['error'] = 'กรุณาอัปโหลดไฟล์ CSV เท่านั้น';
                header('Location: ' . BASE_URL . '/student');
                exit;
            }

            $handle = fopen($file['tmp_name'], 'r');
            if ($handle === false) {
                $_SESSION['error'] = 'ไม่สามารถอ่านไฟล์ได้';
                header('Location: ' . BASE_URL . '/student');
                exit;
            }

            // อ่านหัวตาราง
            $headers = fgetcsv($handle, 10000, ",");
            if ($headers === false) {
                fclose($handle);
                $_SESSION['error'] = 'รูปแบบไฟล์ CSV ไม่ถูกต้อง';
                header('Location: ' . BASE_URL . '/student');
                exit;
            }

            // กำจัด BOM (Byte Order Mark) ถ้ามี (เพื่อไม่ให้ string เทียบไม่ตรง)
            $headers[0] = preg_replace('/[\xef\xbb\xbf]/', '', $headers[0]);
            
            $documents = [];
            while (($data = fgetcsv($handle, 10000, ",")) !== false) {
                if (count($headers) === count($data)) {
                    $row = array_combine($headers, $data);
                    
                    // Map ข้อมูลหลักเพื่อให้ดึงแสดงผลได้ง่าย
                    // ข้อมูลที่เหลือเก็บรวมไว้ใน raw_data
                    $doc = [
                        'national_id' => $row['เลขประจำตัวประชาชน'] ?? '',
                        'class' => $row['ชั้น'] ?? '',
                        'student_id' => $row['เลขประจำตัวนักเรียน'] ?? '',
                        'prefix' => $row['คำนำหน้าชื่อ'] ?? '',
                        'first_name' => $row['ชื่อ'] ?? '',
                        'last_name' => $row['นามสกุล'] ?? '',
                        'gender' => $row['เพศ'] ?? '',
                        'raw_data' => $row
                    ];
                    $documents[] = $doc;
                }
            }
            fclose($handle);

            if (!empty($documents)) {
                try {
                    $this->studentModel->insertMany($documents);
                    $_SESSION['success'] = 'นำเข้าข้อมูลนักเรียนสำเร็จ ' . count($documents) . ' รายการ';
                } catch (\Throwable $e) {
                    error_log('StudentController::importCsv error: ' . $e->getMessage());
                    $_SESSION['error'] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูลนักเรียน';
                }
            } else {
                $_SESSION['error'] = 'ไม่พบข้อมูลในไฟล์ หรือรูปแบบไม่ถูกต้อง';
            }
        }
        
        header('Location: ' . BASE_URL . '/student');
        exit;
    }

    /**
     * เลื่อนชั้นนักเรียนทั้งหมดตามลำดับ
     */
    public function promote()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['confirm'])) {
            try {
                // ลำดับการเลื่อนชั้น (สำคัญ: ต้องทำจากชั้นบนสุดลงมาล่างสุด)
                $promotions = [
                    'ป.6' => ['status' => 'สำเร็จการศึกษา', 'class' => '-', 'raw_data.ห้อง' => '-'],
                    'ป.5' => ['class' => 'ป.6'],
                    'ป.4' => ['class' => 'ป.5'],
                    'ป.3' => ['class' => 'ป.4'],
                    'ป.2' => ['class' => 'ป.3'],
                    'ป.1' => ['class' => 'ป.2'],
                    'อ.3' => ['class' => 'ป.1'],
                    'อ.2' => ['class' => 'อ.3'],
                    'อ.1' => ['class' => 'อ.2']
                ];

                $count = 0;
                foreach ($promotions as $currentClass => $updateData) {
                    $filter = ['class' => $currentClass, 'status' => ['$ne' => 'สำเร็จการศึกษา']];
                    $update = ['$set' => $updateData];
                    $result = $this->studentModel->updateMany($filter, $update);
                    $count += $result->getModifiedCount();
                }

                $_SESSION['success'] = "เลื่อนชั้นนักเรียนสำเร็จแล้ว (อัปเดตข้อมูล $count รายการ)";
            } catch (\Throwable $e) {
                error_log('StudentController::promote error: ' . $e->getMessage());
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการเลื่อนชั้นนักเรียน';
            }
        }
        header('Location: ' . BASE_URL . '/student');
        exit;
    }

    /**
     * ล้างข้อมูลทั้งหมด
     */
    public function clearAll()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->studentModel->deleteAll();
                $_SESSION['success'] = 'ล้างข้อมูลนักเรียนทั้งหมดเรียบร้อยแล้ว';
            } catch (\Throwable $e) {
                error_log('StudentController::clearAll error: ' . $e->getMessage());
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการลบข้อมูล';
            }
        }
        header('Location: ' . BASE_URL . '/student');
        exit;
    }
    
    /**
     * ลบข้อมูลรายบุคคล
     */
    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id'])) {
            try {
                $this->studentModel->delete($_POST['id']);
                $_SESSION['success'] = 'ลบข้อมูลนักเรียนเรียบร้อยแล้ว';
            } catch (\Throwable $e) {
                error_log('StudentController::delete error: ' . $e->getMessage());
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการลบข้อมูล';
            }
        }
        header('Location: ' . BASE_URL . '/student');
        exit;
    }

    /**
     * อัปเดตข้อมูลนักเรียน
     */
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id'])) {
            try {
                $id = $_POST['id'];
                
                $updateData = [
                    'student_id' => $_POST['student_id'] ?? '',
                    'national_id' => $_POST['national_id'] ?? '',
                    'prefix' => $_POST['prefix'] ?? '',
                    'first_name' => $_POST['first_name'] ?? '',
                    'last_name' => $_POST['last_name'] ?? '',
                    'gender' => $_POST['gender'] ?? '',
                    'class' => $_POST['class'] ?? ''
                ];

                // อัปเดตข้อมูลอื่นๆ ที่ถูกส่งมาจาก dynamic fields (ป้องกัน MongoDB operator/dot injection)
                if (isset($_POST['raw_data']) && is_array($_POST['raw_data'])) {
                    foreach ($_POST['raw_data'] as $key => $val) {
                        $cleanKey = trim((string)$key);
                        if ($cleanKey === '' || str_contains($cleanKey, '.') || str_contains($cleanKey, '$') || str_contains($cleanKey, "\0")) {
                            continue;
                        }
                        if (is_scalar($val) || $val === null) {
                            $updateData["raw_data.{$cleanKey}"] = (string)($val ?? '');
                        }
                    }
                }

                $this->studentModel->update($id, $updateData);
                $_SESSION['success'] = 'อัปเดตข้อมูลนักเรียนเรียบร้อยแล้ว';
            } catch (\Throwable $e) {
                error_log('StudentController::update error: ' . $e->getMessage());
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการอัปเดตข้อมูลนักเรียน';
            }
        }
        header('Location: ' . BASE_URL . '/student');
        exit;
    }
}
