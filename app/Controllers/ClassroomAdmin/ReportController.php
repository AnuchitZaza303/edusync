<?php
/**
 * EduSync - Controller: ReportController
 * จัดการการสร้างและดาวน์โหลดรายงาน PDF
 */

namespace App\Controllers\ClassroomAdmin;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\Attendance;
use App\Models\Milk;
use App\Models\Lunch;
use App\Models\Toothbrush;
use App\Models\Growth;
use App\Models\Savings;
use App\Models\AcademicYear;
use App\Models\SystemSetting;
use App\Models\CustomHoliday;
use App\Models\User;
use App\Helpers\ThaiHolidayHelper;
use App\Helpers\ClassroomAdminTermHelper;
use App\Middleware\Auth;


use Mpdf\Mpdf;
use MongoDB\BSON\ObjectId;

class ReportController
{
    private Classroom $classroomModel;
    private Student $studentModel;
    private Attendance $attendanceModel;
    private Milk $milkModel;
    private Lunch $lunchModel;
    private Toothbrush $toothbrushModel;
    private Growth $growthModel;
    private Savings $savingsModel;
    private AcademicYear $academicYearModel;
    private CustomHoliday $customHolidayModel;
    private User $userModel;

    public function __construct()
    {
        $this->classroomModel = new Classroom();
        $this->studentModel = new Student();
        $this->attendanceModel = new Attendance();
        $this->milkModel = new Milk();
        $this->lunchModel = new Lunch();
        $this->toothbrushModel = new Toothbrush();
        $this->growthModel = new Growth();
        $this->savingsModel = new Savings();
        $this->academicYearModel = new AcademicYear();
        $this->customHolidayModel = new CustomHoliday();
        $this->userModel = new User();
    }

    /**
     * หน้าจอเลือกเงื่อนไขรายงาน
     */
    public function index()
    {
        Auth::requireApproved();
        $user = Auth::user();
        $userId = (string) $user['id'];

        $classrooms = Auth::isAdmin() ? $this->classroomModel->findAll() : $this->classroomModel->findByTeacher($userId);
        $termContext = ClassroomAdminTermHelper::resolveSelectedTerm($this->academicYearModel, $_GET['term_id'] ?? null);
        $academicYears  = $termContext['academicYears'];
        $currentTerm    = $termContext['currentTerm'];
        $selectedTerm   = $termContext['selectedTerm'];
        $selectedTermId = $termContext['selectedTermId'];
        $currentTermId  = $termContext['currentTermId'];
        $isCurrentTerm  = $termContext['isCurrentTerm'];
        $isReadOnlyTerm = $termContext['isReadOnlyTerm'];
        $defaultDate    = $termContext['defaultDate'];
        $defaultMonth   = $termContext['defaultMonth'];

        $activeTab = 'report';
        $pageTitle = 'รายงาน PDF - ธุรการชั้นเรียน';
        $content = BASE_PATH . '/views/classroom_admin/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * ดึงข้อมูลและสร้าง PDF
     */
    public function exportPdf()
    {
        Auth::requireApproved();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/report');
            exit;
        }

        if (!ClassroomAdminTermHelper::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            $_SESSION['error'] = 'เซสชันหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าเว็บแล้วลองใหม่';
            header('Location: ' . BASE_URL . '/report');
            exit;
        }

        $classroomId = trim((string)($_POST['classroom_id'] ?? ''));
        $yearMonth = trim((string)($_POST['month'] ?? date('Y-m')));
        $reportType = trim((string)($_POST['report_type'] ?? 'attendance'));
        $termId = $_POST['term_id'] ?? null;

        $validReportTypes = [
            'attendance', 'attendance_semester',
            'milk', 'milk_semester',
            'lunch', 'lunch_semester',
            'toothbrush', 'toothbrush_semester',
            'savings', 'savings_semester',
            'growth', 'growth_semester',
        ];
        if (!in_array($reportType, $validReportTypes, true)) {
            http_response_code(400);
            $_SESSION['error'] = 'ประเภทรายงานไม่ถูกต้อง';
            header('Location: ' . BASE_URL . '/report');
            exit;
        }

        if (!ClassroomAdminTermHelper::isValidYearMonth($yearMonth)) {
            http_response_code(400);
            $_SESSION['error'] = 'รูปแบบเดือนไม่ถูกต้อง';
            header('Location: ' . BASE_URL . '/report');
            exit;
        }

        if (empty($classroomId)) {
            $_SESSION['error'] = 'กรุณาเลือกห้องเรียน';
            header('Location: ' . BASE_URL . '/report');
            exit;
        }

        $classroom = $this->classroomModel->findById($classroomId);
        if (!ClassroomAdminTermHelper::canAccessClassroom($classroom, Auth::user())) {
            http_response_code(403);
            $_SESSION['error'] = 'ไม่พบข้อมูลห้องเรียน หรือคุณไม่มีสิทธิ์เข้าถึงห้องเรียนนี้';
            header('Location: ' . BASE_URL . '/report');
            exit;
        }

        $students = $this->studentModel->findByLevelAndRoom($classroom['level'], $classroom['room']);
        $settings = SystemSetting::getAll();
        
        $parts = explode('-', $yearMonth);
        $year = (int)$parts[0];
        $month = (int)$parts[1];
        
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
        $customHolidays = $this->customHolidayModel->getHolidays($year, $month);
        $holidays = ThaiHolidayHelper::getHolidaysForMonth($year, $month, $customHolidays);

        // เราจะสร้างตัวแปรเพื่อเก็บข้อมูลที่จะส่งไปให้หน้า View PDF
        $data = [
            'classroom' => $classroom,
            'students' => $students,
            'yearMonth' => $yearMonth,
            'reportType' => $reportType,
            'settings' => $settings,
            'daysInMonth' => $daysInMonth,
            'holidays' => $holidays,
            'year' => $year,
            'month' => $month
        ];

        $teacher1 = isset($classroom['teacher_id']) ? $this->userModel->findById((string)$classroom['teacher_id']) : null;
        $teacher2 = isset($classroom['teacher_id_2']) ? $this->userModel->findById((string)$classroom['teacher_id_2']) : null;
        
        $data['teacherName'] = $teacher1 ? (($teacher1['prefix'] ?? '') . ($teacher1['first_name'] ?? '') . ' ' . ($teacher1['last_name'] ?? '')) : '';
        $data['teacher2Name'] = $teacher2 ? (($teacher2['prefix'] ?? '') . ($teacher2['first_name'] ?? '') . ' ' . ($teacher2['last_name'] ?? '')) : '';

        $isSemesterReport = strpos($reportType, '_semester') !== false;
        $baseReportType = str_replace('_semester', '', $reportType);

        if ($isSemesterReport && !empty($termId)) {
            $termContext = ClassroomAdminTermHelper::resolveSelectedTerm($this->academicYearModel, $termId);
            $term = $termContext['selectedTerm'];
        } else {
            $resolvedTerm = ClassroomAdminTermHelper::resolveForMonth($this->academicYearModel, $termId, $yearMonth);
            $term = $resolvedTerm['term'];
        }

        $academicYear = $term ? ($term['year'] ?? '') : '';
        $semester = $term ? ($term['semester'] ?? '') : '';
        $data['semester'] = $semester;
        $data['academicYear'] = $academicYear;
        $data['term_start_date'] = $term ? ($term['start_date'] ?? null) : null;
        $data['term_end_date'] = $term ? ($term['end_date'] ?? null) : null;

        switch ($baseReportType) {
            case 'attendance':
                $record = $isSemesterReport 
                    ? $this->attendanceModel->findSemesterRecords($classroomId, $academicYear, $semester) 
                    : $this->attendanceModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            case 'milk':
                $record = $isSemesterReport 
                    ? $this->milkModel->findSemesterRecords($classroomId, $academicYear, $semester) 
                    : $this->milkModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            case 'lunch':
                $record = $isSemesterReport 
                    ? $this->lunchModel->findSemesterRecords($classroomId, $academicYear, $semester) 
                    : $this->lunchModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            case 'toothbrush':
                $record = $isSemesterReport 
                    ? $this->toothbrushModel->findSemesterRecords($classroomId, $academicYear, $semester) 
                    : $this->toothbrushModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            case 'growth':
                $record = $isSemesterReport 
                    ? $this->growthModel->findSemesterRecords($classroomId, $academicYear, $semester) 
                    : $this->growthModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            case 'savings':
                $record = $isSemesterReport 
                    ? $this->savingsModel->findSemesterRecords($classroomId, $academicYear, $semester) 
                    : $this->savingsModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            default:
                $record = null;
        }

        if ($baseReportType === 'growth') {
            $activityData = [];
            if ($isSemesterReport) {
                if ($record) {
                    foreach ($record as $monthlyRecord) {
                        $ym = $monthlyRecord['year_month'];
                        if (!empty($monthlyRecord['records'])) {
                            foreach ($monthlyRecord['records'] as $item) {
                                $itemArr = (array)$item;
                                $sid = (string)($itemArr['student_id'] ?? '');
                                if ($sid) {
                                    $activityData[$ym][$sid] = $itemArr;
                                }
                            }
                        }
                    }
                }
            } else {
                if ($record && !empty($record['records'])) {
                    foreach ($record['records'] as $item) {
                        $itemArr = (array)$item;
                        $sid = (string)($itemArr['student_id'] ?? '');
                        if ($sid) {
                            $activityData[$sid] = $itemArr;
                        }
                    }
                }
            }
        } else {
            if ($isSemesterReport) {
                $activityData = [];
                if ($record) {
                    foreach ($record as $monthlyRecord) {
                        $ym = $monthlyRecord['year_month'];
                        $activityData[$ym] = $monthlyRecord['records'] ?? [];
                    }
                }
            } else {
                $activityData = $record ? ($record['records'] ?? []) : [];
            }
        }
        
        $data['activityData'] = $activityData;
        $data['isSemesterReport'] = $isSemesterReport;
        $data['baseReportType'] = $baseReportType;

        // กรณีเป็นภาคเรียนย้อนหลัง ให้รวม/ดึงรายชื่อนักเรียนที่เคยมีบันทึกในภาคเรียนนั้นด้วย
        $currentTerm = $this->academicYearModel->getCurrent();
        $isReadOnlyReport = !$term || !$currentTerm || ((string)$term['_id'] !== (string)$currentTerm['_id']);
        if ($isReadOnlyReport && !empty($activityData)) {
            $recordedIds = [];
            if ($isSemesterReport) {
                foreach ($activityData as $ymData) {
                    foreach (array_keys((array)$ymData) as $sid) {
                        $recordedIds[(string)$sid] = true;
                    }
                }
            } else {
                foreach (array_keys((array)$activityData) as $sid) {
                    $recordedIds[(string)$sid] = true;
                }
            }

            if (!empty($recordedIds)) {
                $allStudents = $this->studentModel->findAll();
                $resolvedStudents = ClassroomAdminTermHelper::resolveStudentsForClassroom(
                    $allStudents,
                    $classroom,
                    array_keys($recordedIds),
                    true
                );
                if (!empty($resolvedStudents)) {
                    usort($resolvedStudents, function($a, $b) {
                        $getGenderCode = function($student) {
                            $prefix = $student['prefix'] ?? '';
                            if ($prefix === 'เด็กชาย' || $prefix === 'นาย') return 1;
                            if ($prefix === 'เด็กหญิง' || $prefix === 'นางสาว' || $prefix === 'นาง') return 2;
                            $rawGender = $student['raw_data']['เพศ'] ?? '';
                            if ($rawGender === 'ชาย') return 1;
                            if ($rawGender === 'หญิง') return 2;
                            return 3;
                        };
                        $gA = $getGenderCode($a);
                        $gB = $getGenderCode($b);
                        if ($gA !== $gB) return $gA <=> $gB;
                        return ((int)($a['student_id'] ?? 0)) <=> ((int)($b['student_id'] ?? 0));
                    });
                    $data['students'] = $resolvedStudents;
                }
            }
        }
        
        // เราจะใช้ template แยกสำหรับ semester
        $templateFile = $isSemesterReport 
            ? '/views/classroom_admin/partials/_report_semester_template_pdf.php' 
            : '/views/classroom_admin/partials/_report_template_pdf.php';

        // 1. ดึง HTML ออกมาจาก View
        ob_start();
        extract($data);
        require BASE_PATH . $templateFile;
        $html = ob_get_clean();

        // 2. สร้าง PDF ด้วย mPDF
        try {
            $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
            $fontDirs = $defaultConfig['fontDir'];
            
            $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
            $fontData = $defaultFontConfig['fontdata'];
            
            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => ($baseReportType !== 'growth') ? 'A4-L' : 'A4',
                'margin_left' => 8,
                'margin_right' => 8,
                'margin_top' => 5,
                'margin_bottom' => 5,
                'margin_header' => 0,
                'margin_footer' => 0,
                'fontDir' => array_merge($fontDirs, [
                    BASE_PATH . '/assets/fonts',
                ]),
                'fontdata' => $fontData + [
                    'thsarabun' => [
                        'R' => 'THSarabun.ttf',
                        'B' => 'THSarabun Bold.ttf',
                        'I' => 'THSarabun Italic.ttf',
                        'BI' => 'THSarabun BoldItalic.ttf',
                    ]
                ],
                'default_font_size' => 12,
                'default_font' => 'thsarabun',
                'tempDir' => BASE_PATH . '/tmp'
            ]);
            
            // ปรับ Title ของไฟล์ PDF
            $mpdf->SetTitle('รายงานสรุปผล - ' . ($classroom['level'] ?? '') . '/' . ($classroom['room'] ?? ''));
            
            // พิมพ์ HTML ลงใน PDF
            $mpdf->WriteHTML($html);
            
            // ดาวน์โหลดหรือดูในเบราว์เซอร์ ('I' = ดู, 'D' = ดาวน์โหลด)
            $filename = 'Report_' . date('Ymd_His') . '.pdf';
            $mpdf->Output($filename, 'I');
            
        } catch (\Mpdf\MpdfException $e) {
            error_log('ReportController::exportPdf error: ' . $e->getMessage());
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการสร้าง PDF กรุณาลองใหม่อีกครั้ง';
            header('Location: ' . BASE_URL . '/report');
            exit;
        }
    }
}
