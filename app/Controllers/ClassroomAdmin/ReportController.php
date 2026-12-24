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
     * ตรวจสอบว่าเป็นคำขอแบบ AJAX / Fetch หรือไม่
     */
    private function isAjaxRequest(): bool
    {
        $xrw = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        if ($xrw === 'xmlhttprequest') {
            return true;
        }
        $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        return str_contains($accept, 'application/json');
    }

    /**
     * ส่งข้อผิดพลาดกลับอย่างเหมาะสม (JSON สำหรับ AJAX / Redirect สำหรับฟอร์มปกติ)
     */
    private function respondExportError(int $statusCode, string $message, ?string $adminDetail = null): void
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        if ($this->isAjaxRequest()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            $payload = [
                'success' => false,
                'message' => $message,
            ];
            if ($adminDetail !== null && $adminDetail !== '' && Auth::isAdmin()) {
                $payload['detail'] = $adminDetail;
            }
            echo json_encode($payload, JSON_UNESCAPED_UNICODE);
            exit;
        }

        http_response_code($statusCode);
        $_SESSION['error'] = $message;
        header('Location: ' . BASE_URL . '/report');
        exit;
    }

    /**
     * แปลงโครงสร้าง MongoDB BSONDocument / BSONArray เป็น PHP array ล้วนแบบ recursive
     */
    private function normalizeBson($value)
    {
        if ($value instanceof \MongoDB\Model\BSONDocument || $value instanceof \MongoDB\Model\BSONArray) {
            $value = $value->getArrayCopy();
        } elseif (is_object($value) && $value instanceof \Traversable) {
            $value = iterator_to_array($value);
        }

        if (is_array($value)) {
            $result = [];
            foreach ($value as $k => $v) {
                $result[$k] = $this->normalizeBson($v);
            }
            return $result;
        }

        return $value;
    }

    /**
     * หาโฟลเดอร์ชั่วคราวที่เขียนได้สำหรับ mPDF (fallback ไปยัง system temp หาก BASE_PATH/tmp เขียนไม่ได้)
     */
    private function resolveMpdfTempDir(): string
    {
        $candidates = [
            BASE_PATH . '/tmp',
            rtrim(sys_get_temp_dir(), '/\\') . '/edusync_mpdf',
        ];

        foreach ($candidates as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $mpdfSub = $dir . '/mpdf';
            if (!is_dir($mpdfSub)) {
                @mkdir($mpdfSub, 0775, true);
            }
            if (is_dir($dir) && is_writable($dir) && is_dir($mpdfSub) && is_writable($mpdfSub)) {
                return $dir;
            }
        }

        return BASE_PATH . '/tmp';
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
            $this->respondExportError(403, 'เซสชันหมดอายุหรือไม่ถูกต้อง กรุณารีเฟรชหน้าเว็บแล้วลองใหม่');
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
            $this->respondExportError(400, 'ประเภทรายงานไม่ถูกต้อง');
        }

        if (!ClassroomAdminTermHelper::isValidYearMonth($yearMonth)) {
            $this->respondExportError(400, 'รูปแบบเดือนไม่ถูกต้อง');
        }

        if (empty($classroomId)) {
            $this->respondExportError(400, 'กรุณาเลือกห้องเรียน');
        }

        try {
            $classroom = $this->classroomModel->findById($classroomId);
            if (!ClassroomAdminTermHelper::canAccessClassroom($classroom, Auth::user())) {
                $this->respondExportError(403, 'ไม่พบข้อมูลห้องเรียน หรือคุณไม่มีสิทธิ์เข้าถึงห้องเรียนนี้');
            }

            $level = (string)($classroom['level'] ?? '');
            $room  = (string)($classroom['room'] ?? '');
            $students = $this->studentModel->findByLevelAndRoom($level, $room);
            $settings = SystemSetting::getAll();

            $parts = explode('-', $yearMonth);
            $year = (int)$parts[0];
            $month = (int)$parts[1];

            $daysInMonth = (int) date('t', mktime(0, 0, 0, $month, 1, $year));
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

            $teacher1Id = trim((string)($classroom['teacher_id'] ?? ''));
            $teacher2Id = trim((string)($classroom['teacher_id_2'] ?? ''));
            $teacher1 = $teacher1Id !== '' ? $this->userModel->findById($teacher1Id) : null;
            $teacher2 = $teacher2Id !== '' ? $this->userModel->findById($teacher2Id) : null;

            $data['teacherName'] = $teacher1 ? trim(($teacher1['prefix'] ?? '') . ($teacher1['first_name'] ?? '') . ' ' . ($teacher1['last_name'] ?? '')) : '';
            $data['teacher2Name'] = $teacher2 ? trim(($teacher2['prefix'] ?? '') . ($teacher2['first_name'] ?? '') . ' ' . ($teacher2['last_name'] ?? '')) : '';

            $isSemesterReport = strpos($reportType, '_semester') !== false;
            $baseReportType = str_replace('_semester', '', $reportType);

            if ($isSemesterReport && !empty($termId)) {
                $termContext = ClassroomAdminTermHelper::resolveSelectedTerm($this->academicYearModel, (string)$termId);
                $term = $termContext['selectedTerm'];
            } else {
                $resolvedTerm = ClassroomAdminTermHelper::resolveForMonth($this->academicYearModel, $termId !== null ? (string)$termId : null, $yearMonth);
                $term = $resolvedTerm['term'];
            }

            $academicYear = $term ? (string)($term['year'] ?? '') : '';
            $semester = $term ? (string)($term['semester'] ?? '') : '';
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
                            $ym = (string)($monthlyRecord['year_month'] ?? '');
                            if ($ym === '') continue;
                            $rawItems = $this->normalizeBson($monthlyRecord['records'] ?? []);
                            if (is_array($rawItems)) {
                                foreach ($rawItems as $item) {
                                    $itemArr = is_array($item) ? $item : (array)$item;
                                    $sid = (string)($itemArr['student_id'] ?? '');
                                    if ($sid !== '') {
                                        $activityData[$ym][$sid] = $itemArr;
                                    }
                                }
                            }
                        }
                    }
                } else {
                    $rawItems = $record ? $this->normalizeBson($record['records'] ?? []) : [];
                    if (is_array($rawItems)) {
                        foreach ($rawItems as $item) {
                            $itemArr = is_array($item) ? $item : (array)$item;
                            $sid = (string)($itemArr['student_id'] ?? '');
                            if ($sid !== '') {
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
                            $ym = (string)($monthlyRecord['year_month'] ?? '');
                            if ($ym === '') continue;
                            $normalized = $this->normalizeBson($monthlyRecord['records'] ?? []);
                            $activityData[$ym] = is_array($normalized) ? $normalized : [];
                        }
                    }
                } else {
                    $normalized = $record ? $this->normalizeBson($record['records'] ?? []) : [];
                    $activityData = is_array($normalized) ? $normalized : [];
                }
            }

            $data['activityData'] = $activityData;
            $data['isSemesterReport'] = $isSemesterReport;
            $data['baseReportType'] = $baseReportType;

            // เตรียมข้อมูลวันหยุดและจำนวนวันเปิดเรียนล่วงหน้าสำหรับรายงานรายภาคเรียน
            if ($isSemesterReport && $baseReportType !== 'growth') {
                $semesterHolidayCache = [];
                $semesterOpenedDaysCache = [];
                $termStartDate = $data['term_start_date'];
                $termEndDate   = $data['term_end_date'];

                foreach (array_keys($activityData) as $ym) {
                    if (!ClassroomAdminTermHelper::isValidYearMonth((string)$ym)) {
                        continue;
                    }
                    $ymParts = explode('-', (string)$ym);
                    $y = (int)$ymParts[0];
                    $m = (int)$ymParts[1];
                    $cHol = $this->customHolidayModel->getHolidays($y, $m);
                    $hols = ThaiHolidayHelper::getHolidaysForMonth($y, $m, $cHol);
                    $semesterHolidayCache[$ym] = $hols;

                    $dim = (int) date('t', mktime(0, 0, 0, $m, 1, $y));
                    $openedDays = 0;
                    for ($d = 1; $d <= $dim; $d++) {
                        $ts = mktime(0, 0, 0, $m, $d, $y);
                        $dateStr = date('Y-m-d', $ts);
                        $dow = (int) date('w', $ts);
                        $isWeekend = ($dow === 0 || $dow === 6);

                        $outOfTerm = false;
                        if (!empty($termStartDate) && $dateStr < $termStartDate) $outOfTerm = true;
                        if (!empty($termEndDate) && $dateStr > $termEndDate) $outOfTerm = true;

                        if (!$isWeekend && empty($hols[$d]) && !$outOfTerm) {
                            $openedDays++;
                        }
                    }
                    $semesterOpenedDaysCache[$ym] = $openedDays;
                }
                $data['semesterHolidayCache'] = $semesterHolidayCache;
                $data['semesterOpenedDaysCache'] = $semesterOpenedDaysCache;
            }

            // กรณีเป็นภาคเรียนย้อนหลัง ให้รวม/ดึงรายชื่อนักเรียนที่เคยมีบันทึกในภาคเรียนนั้นด้วย
            $currentTerm = $this->academicYearModel->getCurrent();
            $isReadOnlyReport = !$term || !$currentTerm || ((string)$term['_id'] !== (string)$currentTerm['_id']);
            if ($isReadOnlyReport && !empty($activityData)) {
                $recordedIds = [];
                if ($isSemesterReport) {
                    foreach ($activityData as $ymData) {
                        if (is_array($ymData)) {
                            foreach (array_keys($ymData) as $sid) {
                                $recordedIds[(string)$sid] = true;
                            }
                        }
                    }
                } else {
                    foreach (array_keys($activityData) as $sid) {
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
            if (!class_exists(Mpdf::class)) {
                $this->respondExportError(500, 'ไม่พบไลบรารีสร้าง PDF (mPDF) บนเซิร์ฟเวอร์', 'Missing vendor package: mpdf/mpdf');
            }

            @ini_set('pcre.backtrack_limit', '5000000');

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
                'tempDir' => $this->resolveMpdfTempDir(),
            ]);

            // ปรับ Title ของไฟล์ PDF
            $mpdf->SetTitle('รายงานสรุปผล - ' . $level . '/' . $room);

            // พิมพ์ HTML ลงใน PDF
            $mpdf->WriteHTML((string)$html);

            // ล้าง buffer ที่อาจค้างอยู่ก่อนส่ง PDF stream
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }

            // ดาวน์โหลดหรือดูในเบราว์เซอร์ ('I' = ดู, 'D' = ดาวน์โหลด)
            $filename = 'Report_' . date('Ymd_His') . '.pdf';
            $mpdf->Output($filename, 'I');
            exit;

        } catch (\Throwable $e) {
            error_log(sprintf(
                'ReportController::exportPdf error [%s]: %s in %s:%d',
                get_class($e),
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            ));
            $shortDetail = get_class($e) . ': ' . $e->getMessage();
            $this->respondExportError(500, 'เกิดข้อผิดพลาดในการสร้าง PDF กรุณาลองใหม่อีกครั้ง', $shortDetail);
        }
    }
}
