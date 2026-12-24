<?php
/**
 * EduSync - Controller: DashboardController
 * หน้า Dashboard สำหรับผู้ใช้ทั่วไป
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


class DashboardController
{
    /**
     * แสดงหน้า Dashboard
     */
    public function index(): void
    {
        Auth::requireApproved();

        $user = Auth::user();
        $pageTitle = 'แดชบอร์ด';
        $content = BASE_PATH . '/views/dashboard/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }
}
