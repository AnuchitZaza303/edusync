<?php
/**
 * EduSync - Controller: ClassroomAdminController
 * ควบคุมและประสานงานระบบธุรการชั้นเรียนทั้งหมด (รวม 8 โมดูลหลัก)
 * เข้าถึงผ่าน URL เดียว: /classroom_admin?tab={tab}
 */

namespace App\Controllers\ClassroomAdmin;

use App\Models\Classroom;
use App\Models\AcademicYear;
use App\Helpers\ClassroomAdminTermHelper;
use App\Middleware\Auth;

class ClassroomAdminController
{
    private Classroom $classroomModel;
    private AcademicYear $academicYearModel;
    private AttendanceController $attendanceController;
    private DailyRecordController $dailyRecordController;
    private GrowthController $growthController;
    private LunchController $lunchController;
    private MilkController $milkController;
    private ReportController $reportController;
    private SavingsController $savingsController;
    private ToothbrushController $toothbrushController;

    public function __construct()
    {
        Auth::requireApproved();
        $this->classroomModel = new Classroom();
        $this->academicYearModel = new AcademicYear();
        $this->attendanceController = new AttendanceController();
        $this->dailyRecordController = new DailyRecordController();
        $this->growthController = new GrowthController();
        $this->lunchController = new LunchController();
        $this->milkController = new MilkController();
        $this->reportController = new ReportController();
        $this->savingsController = new SavingsController();
        $this->toothbrushController = new ToothbrushController();
    }

    /**
     * หน้าหลักธุรการชั้นเรียน (จัดการแสดงผลตาม Tab)
     */
    public function index(): void
    {
        $user = Auth::user();
        $userId = (string) ($user['id'] ?? '');
        $isAdmin = Auth::isAdmin();

        $classrooms = $isAdmin ? $this->classroomModel->findAll() : $this->classroomModel->findByTeacher($userId);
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

        $activeTab = trim($_GET['tab'] ?? 'daily_record');
        $validTabs = ['daily_record', 'attendance', 'milk', 'lunch', 'toothbrush', 'growth', 'savings', 'report'];
        if (!in_array($activeTab, $validTabs, true)) {
            $activeTab = 'daily_record';
        }

        $titles = [
            'daily_record' => 'บันทึกกิจกรรมประจำวัน (รวม) - ธุรการชั้นเรียน',
            'attendance'   => 'บันทึกการมาเรียน - ธุรการชั้นเรียน',
            'milk'         => 'บันทึกการดื่มนม - ธุรการชั้นเรียน',
            'lunch'        => 'บันทึกอาหารกลางวัน - ธุรการชั้นเรียน',
            'toothbrush'   => 'บันทึกการแปรงฟัน - ธุรการชั้นเรียน',
            'growth'       => 'บันทึกน้ำหนักและส่วนสูง - ธุรการชั้นเรียน',
            'savings'      => 'บันทึกการออมเงิน - ธุรการชั้นเรียน',
            'report'       => 'รายงาน PDF - ธุรการชั้นเรียน',
        ];

        $pageTitle = $titles[$activeTab] ?? 'ธุรการชั้นเรียน';
        $content = BASE_PATH . '/views/classroom_admin/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * จัดการคำขอ AJAX / Action ย่อย
     */
    public function handle(string $action, string $subaction = ''): void
    {
        switch ($action) {
            case 'attendance':
                if ($subaction === 'load') {
                    $this->attendanceController->loadMonth();
                } elseif ($subaction === 'save') {
                    $this->attendanceController->save();
                } else {
                    $this->redirectTab('attendance');
                }
                break;

            case 'daily_record':
                if ($subaction === 'load') {
                    $this->dailyRecordController->loadDate();
                } elseif ($subaction === 'save') {
                    $this->dailyRecordController->saveDate();
                } else {
                    $this->redirectTab('daily_record');
                }
                break;

            case 'milk':
                if ($subaction === 'load') {
                    $this->milkController->loadMonth();
                } elseif ($subaction === 'save') {
                    $this->milkController->save();
                } else {
                    $this->redirectTab('milk');
                }
                break;

            case 'lunch':
                if ($subaction === 'load') {
                    $this->lunchController->loadMonth();
                } elseif ($subaction === 'save') {
                    $this->lunchController->save();
                } else {
                    $this->redirectTab('lunch');
                }
                break;

            case 'toothbrush':
                if ($subaction === 'load') {
                    $this->toothbrushController->loadMonth();
                } elseif ($subaction === 'save') {
                    $this->toothbrushController->save();
                } else {
                    $this->redirectTab('toothbrush');
                }
                break;

            case 'growth':
                if ($subaction === 'load') {
                    $this->growthController->loadMonth();
                } elseif ($subaction === 'save') {
                    $this->growthController->save();
                } else {
                    $this->redirectTab('growth');
                }
                break;

            case 'savings':
                if ($subaction === 'load') {
                    $this->savingsController->loadMonth();
                } elseif ($subaction === 'save') {
                    $this->savingsController->save();
                } else {
                    $this->redirectTab('savings');
                }
                break;

            case 'report':
                if ($subaction === 'export') {
                    $this->reportController->exportPdf();
                } else {
                    $this->redirectTab('report');
                }
                break;

            default:
                $this->index();
                break;
        }
    }

    private function redirectTab(string $tab): void
    {
        $params = $_GET;
        unset($params['url'], $params['tab']);
        $qs = !empty($params) ? '&' . http_build_query($params) : '';
        header('Location: ' . BASE_URL . '/classroom_admin?tab=' . urlencode($tab) . $qs);
        exit;
    }
}
