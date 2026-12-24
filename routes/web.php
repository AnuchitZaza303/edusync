<?php
/**
 * ไฟล์จัดการเส้นทาง (Routing) ของระบบ
 * ควบคุมว่า URL ไหน จะวิ่งไปที่ Controller ใด
 */

use App\Controllers\SettingsController;
use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\AdminController;
use App\Controllers\AcademicYearController;
use App\Controllers\StudentController;
use App\Controllers\ClassroomController;
use App\Controllers\ClassroomAdmin\ClassroomAdminController;
use App\Controllers\ClassroomAdmin\AttendanceController;
use App\Controllers\ClassroomAdmin\MilkController;
use App\Controllers\ClassroomAdmin\LunchController;
use App\Controllers\ClassroomAdmin\ToothbrushController;
use App\Controllers\ClassroomAdmin\GrowthController;
use App\Controllers\ClassroomAdmin\DailyRecordController;
use App\Controllers\ClassroomAdmin\ReportController;
use App\Controllers\ClassroomAdmin\SavingsController;
use App\Controllers\SubjectController;
use App\Controllers\ClubController;
use App\Controllers\CharacteristicController;
use App\Controllers\ReadingAnalysisController;
use App\Controllers\CurriculumIndicatorController;
use App\Controllers\Pp5Controller;

$redirectClassroomAdminTab = function(string $tab) {
    $params = $_GET;
    unset($params['url'], $params['tab']);
    $qs = !empty($params) ? '&' . http_build_query($params) : '';
    header('Location: ' . BASE_URL . '/classroom_admin?tab=' . $tab . $qs);
    exit;
};

switch ($page) {
    case 'settings':
        $controller = new SettingsController();
        switch ($action) {
            case 'update-general':
                $controller->updateGeneral();
                break;
            case 'update-school-info':
                $controller->updateSchoolInfo();
                break;
            case 'add-holiday':
                $controller->addHoliday();
                break;
            case 'remove-holiday':
                $controller->removeHoliday();
                break;
            case 'update-status':
                $controller->ajaxSystemUpdateStatus();
                break;
            case 'update-notify':
                $controller->ajaxSystemUpdateNotify();
                break;
            case 'update-check':
                $controller->ajaxSystemUpdateCheck();
                break;
            case 'update-progress':
                $controller->ajaxSystemUpdateProgress();
                break;
            case 'update-save-config':
                $controller->ajaxSystemUpdateSaveConfig();
                break;
            case 'update-apply':
                $controller->ajaxSystemUpdateApply();
                break;
            case 'update-rollback':
                $controller->ajaxSystemUpdateRollback();
                break;
            case 'update-delete-snapshot':
                $controller->ajaxSystemUpdateDeleteSnapshot();
                break;
            default:
                $controller->index();
                break;
        }
        break;

    case '':
        $controller = new HomeController();
        $controller->index();
        break;

    case 'waiting':
        $controller = new HomeController();
        $controller->waiting();
        break;

    case 'login':
        $controller = new AuthController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === '') {
            $controller->login();
        } else {
            $controller->showLogin();
        }
        break;

    case 'register':
        $controller = new AuthController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->register();
        } else {
            $controller->showRegister();
        }
        break;

    case 'logout':
        $controller = new AuthController();
        $controller->logout();
        break;

    case 'dashboard':
        $controller = new DashboardController();
        $controller->index();
        break;

    case 'admin':
        $controller = new AdminController();
        switch ($action) {
            case 'users':
                $controller->listUsers();
                break;
            case 'delete-user':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $controller->deleteUser();
                }
                break;
            case 'update-role':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $controller->updateRole();
                }
                break;
            case 'approve-user':
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $controller->approveUser();
                }
                break;
            default:
                $controller->index();
                break;
        }
        break;

    case 'academic-year':
        $controller = new AcademicYearController();
        switch ($action) {
            case 'store':
                $controller->store();
                break;
            case 'update':
                $controller->update();
                break;
            case 'set-current':
                $controller->set_current();
                break;
            case 'delete':
                $controller->delete();
                break;
            default:
                $controller->index();
                break;
        }
        break;

    case 'subject':
    case 'course-structure':
        $controller = new SubjectController();
        switch ($action) {
            case 'store':
                $controller->store();
                break;
            case 'update':
                $controller->update();
                break;
            case 'delete':
                $controller->delete();
                break;
            case 'get':
                $controller->get();
                break;
            case 'seed-curriculum':
                $controller->seedCurriculum();
                break;
            case 'copy-curriculum':
                $controller->copyCurriculum();
                break;
            default:
                $controller->index();
                break;
        }
        break;

    case 'club':
    case 'activity':
        $controller = new ClubController();
        switch ($action) {
            case 'store':
                $controller->store();
                break;
            case 'update':
                $controller->update();
                break;
            case 'delete':
                $controller->delete();
                break;
            case 'get':
                $controller->get();
                break;
            case 'members':
                $controller->members();
                break;
            case 'add-members':
                $controller->addMembers();
                break;
            case 'remove-member':
                $controller->removeMember();
                break;
            case 'get-available-students':
                $controller->getAvailableStudents();
                break;
            case 'seed-demo':
                $controller->seedDemo();
                break;
            default:
                $controller->index();
                break;
        }
        break;

    case 'characteristic':
    case 'indicators':
        $controller = new CharacteristicController();
        switch ($action) {
            case 'get':
                $controller->get();
                break;
            case 'update':
                $controller->update();
                break;
            case 'seed-defaults':
                $controller->seedDefaults();
                break;
            default:
                $controller->index();
                break;
        }
        break;

    case 'reading-analysis':
    case 'reading-indicator':
    case 'reading':
        $controller = new ReadingAnalysisController();
        switch ($action) {
            case 'get':
                $controller->get();
                break;
            case 'update':
                $controller->update();
                break;
            case 'seed-defaults':
                $controller->seedDefaults();
                break;
            default:
                $controller->index();
                break;
        }
        break;

    case 'curriculum-indicator':
    case 'curriculum-indicators':
    case 'subject-indicator':
    case 'subject-indicators':
        $controller = new CurriculumIndicatorController();
        switch ($action) {
            case 'store':
                $controller->store();
                break;
            case 'update':
                $controller->update();
                break;
            case 'delete':
                $controller->delete();
                break;
            case 'get':
                $controller->get();
                break;
            case 'get-by-subject':
                $controller->getBySubjectAjax();
                break;
            case 'seed-defaults':
                $controller->seedDefaults();
                break;
            default:
                $controller->index();
                break;
        }
        break;

    case 'pp5':
    case 'pp-5':
    case 'pp_5':
        $controller = new Pp5Controller();
        switch ($action) {
            case 'save':
                $controller->save();
                break;
            case 'save-batch':
                $controller->saveBatch();
                break;
            case 'save-subject-scores':
                $controller->saveSubjectScores();
                break;
            case 'save-subject-indicators':
                $controller->saveSubjectIndicators();
                break;
            case 'print':
                $controller->print();
                break;
            case 'excel':
                $controller->excel();
                break;
            case 'cover':
                $controller->cover();
                break;
            default:
                $controller->index();
                break;
        }
        break;

    case 'subject-score':
    case 'subject-scores':
    case 'scores':
        $qs = !empty($_SERVER['QUERY_STRING']) ? '&' . $_SERVER['QUERY_STRING'] : '';
        header('Location: ' . BASE_URL . '/pp5?tab=scores' . $qs);
        exit;

    case 'student':
        $controller = new StudentController();
        switch ($action) {
            case 'import-csv':
                $controller->importCsv();
                break;
            case 'promote':
                $controller->promote();
                break;
            case 'clear':
                $controller->clearAll();
                break;
            case 'delete':
                $controller->delete();
                break;
            case 'update':
                $controller->update();
                break;
            default:
                $controller->index();
                break;
        }
        break;

    case 'classroom':
        $controller = new ClassroomController();
        switch ($action) {
            case 'store':
                $controller->store();
                break;
            case 'delete':
                $controller->delete();
                break;
            case 'assign-teacher':
                $controller->assignTeacher();
                break;
            case 'students':
                $controller->manageStudents();
                break;
            case 'add-students':
                $controller->addStudents();
                break;
            case 'remove-student':
                $controller->removeStudent();
                break;
            default:
                $controller->index();
                break;
        }
        break;

    case 'classroom_admin':
    case 'classroom-admin':
    case 'class-admin':
        $subaction = $parts[2] ?? '';
        $controller = new ClassroomAdminController();
        if ($action !== '') {
            $controller->handle($action, $subaction);
        } else {
            $controller->index();
        }
        break;

    case 'attendance':
        $controller = new AttendanceController();
        switch ($action) {
            case 'load':
                $controller->loadMonth();
                break;
            case 'save':
                $controller->save();
                break;
            case 'print':
                $controller->print();
                break;
            default:
                $redirectClassroomAdminTab('attendance');
                break;
        }
        break;

    case 'milk':
        $controller = new MilkController();
        switch ($action) {
            case 'load':
                $controller->loadMonth();
                break;
            case 'save':
                $controller->save();
                break;
            case 'print':
                $controller->print();
                break;
            default:
                $redirectClassroomAdminTab('milk');
                break;
        }
        break;

    case 'lunch':
        $controller = new LunchController();
        switch ($action) {
            case 'load':
                $controller->loadMonth();
                break;
            case 'save':
                $controller->save();
                break;
            default:
                $redirectClassroomAdminTab('lunch');
                break;
        }
        break;

    case 'toothbrush':
        $controller = new ToothbrushController();
        switch ($action) {
            case 'load':
                $controller->loadMonth();
                break;
            case 'save':
                $controller->save();
                break;
            case 'print':
                $controller->print();
                break;
            default:
                $redirectClassroomAdminTab('toothbrush');
                break;
        }
        break;

    case 'growth':
        $controller = new GrowthController();
        switch ($action) {
            case 'load':
                $controller->loadMonth();
                break;
            case 'save':
                $controller->save();
                break;
            case 'print':
                $controller->print();
                break;
            default:
                $redirectClassroomAdminTab('growth');
                break;
        }
        break;

    case 'daily_record':
        $controller = new DailyRecordController();
        switch ($action) {
            case 'load':
                $controller->loadDate();
                break;
            case 'save':
                $controller->saveDate();
                break;
            default:
                $redirectClassroomAdminTab('daily_record');
                break;
        }
        break;

    case 'savings':
        $controller = new SavingsController();
        switch ($action) {
            case 'load':
                $controller->loadMonth();
                break;
            case 'save':
                $controller->save();
                break;
            default:
                $redirectClassroomAdminTab('savings');
                break;
        }
        break;

    case 'report':
        $controller = new ReportController();
        if ($action === 'export') {
            $controller->exportPdf();
        } else {
            $redirectClassroomAdminTab('report');
        }
        break;

    default:
        // ถ้าไม่พบ URL ที่ตรงกัน (404 Not Found)
        http_response_code(404);
        $content = BASE_PATH . '/views/error/404.php';
        require_once BASE_PATH . '/views/layouts/main.php';
        break;
}
