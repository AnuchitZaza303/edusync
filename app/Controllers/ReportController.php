<?php
/**
 * EduSync - Controller: ReportController
 * จัดการการสร้างและดาวน์โหลดรายงาน PDF
 */

namespace App\Controllers;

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
        $academicYears = $this->academicYearModel->findAll();
        $currentTerm = $this->academicYearModel->getCurrent();

        $pageTitle = 'รายงาน PDF';
        $content = BASE_PATH . '/views/report/index.php';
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

        $classroomId = $_POST['classroom_id'] ?? '';
        $yearMonth = $_POST['month'] ?? date('Y-m');
        $reportType = $_POST['report_type'] ?? 'attendance'; // 'attendance', 'daily' etc.

        if (empty($classroomId)) {
            $_SESSION['error'] = 'กรุณาเลือกห้องเรียน';
            header('Location: ' . BASE_URL . '/report');
            exit;
        }

        if (Auth::isAdmin()) {
            $classroom = $this->classroomModel->findById($classroomId);
        } else {
            $classroom = current(array_filter($this->classroomModel->findByTeacher((string)Auth::user()['id']), function($c) use ($classroomId) {
                return (string)$c['_id'] === $classroomId;
            }));
        }

        if (!$classroom) {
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

        $term = $this->academicYearModel->getCurrent();
        $academicYear = $term ? $term['year'] : '';
        $semester = $term ? $term['semester'] : '';
        $data['semester'] = $semester;
        $data['academicYear'] = $academicYear;
        $data['term_start_date'] = $term ? ($term['start_date'] ?? null) : null;
        $data['term_end_date'] = $term ? ($term['end_date'] ?? null) : null;
        
        switch ($reportType) {
            case 'attendance':
                $record = $this->attendanceModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            case 'milk':
                $record = $this->milkModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            case 'lunch':
                $record = $this->lunchModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            case 'toothbrush':
                $record = $this->toothbrushModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            case 'growth':
                $record = $this->growthModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            case 'savings':
                $record = $this->savingsModel->findMonthlyRecord($classroomId, $academicYear, $semester, $yearMonth);
                break;
            default:
                $record = null;
        }

        if ($reportType === 'growth') {
            $activityData = [];
            if ($record && !empty($record['records'])) {
                foreach ($record['records'] as $item) {
                    $itemArr = (array)$item;
                    $sid = (string)($itemArr['student_id'] ?? '');
                    if ($sid) {
                        $activityData[$sid] = $itemArr;
                    }
                }
            }
        } else {
            $activityData = $record ? ($record['records'] ?? []) : [];
        }
        $data['activityData'] = $activityData;

        // 1. ดึง HTML ออกมาจาก View
        ob_start();
        extract($data);
        require BASE_PATH . '/views/report/template_pdf.php';
        $html = ob_get_clean();

        // 2. สร้าง PDF ด้วย mPDF
        try {
            $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
            $fontDirs = $defaultConfig['fontDir'];
            
            $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
            $fontData = $defaultFontConfig['fontdata'];
            
            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => ($reportType !== 'growth') ? 'A4-L' : 'A4',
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
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการสร้าง PDF: ' . $e->getMessage();
            header('Location: ' . BASE_URL . '/report');
            exit;
        }
    }
}
