<?php
/**
 * EduSync - Controller: HomeController
 * หน้าแรกของระบบสำหรับผู้ใช้งานทุกคนเมื่อเข้าสู่ระบบสำเร็จ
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


class HomeController
{
    public function index(): void
    {
        if (Auth::isLoggedIn() && !Auth::isApproved()) {
            header('Location: ' . BASE_URL . '/waiting');
            exit;
        }

        $totalStudents = 0;
        $totalBoys = 0;
        $totalGirls = 0;
        $classStats = [];
        $dailyChartData = [
            'labels' => [],
            'attendance' => [],
            'milk' => [],
            'lunch' => [],
            'toothbrush' => []
        ];

        if (Auth::isLoggedIn()) {
            $studentModel = new Student();
            $classroomModel = new Classroom();
            
            $students = $studentModel->findAll();
            $classrooms = $classroomModel->findAll();
            
            foreach ($classrooms as $c) {
                $className = $c['level'] . '/' . $c['room'];
                $classStats[$className] = [
                    'total' => 0,
                    'boys' => 0,
                    'girls' => 0
                ];
            }
            
            foreach ($students as $student) {
                $totalStudents++;
                $isBoy = (isset($student['gender']) && $student['gender'] === 'ชาย');
                if ($isBoy) {
                    $totalBoys++;
                } else {
                    $totalGirls++;
                }
                
                $className = trim($student['class'] ?? 'ไม่ระบุ');
                if (strpos($className, '/') === false) {
                    $room = trim($student['raw_data']['ห้อง'] ?? '');
                    if (!empty($room) && $room !== '-') {
                        $className .= '/' . $room;
                    }
                }
                
                if (!isset($classStats[$className])) {
                    $classStats[$className] = [
                        'total' => 0,
                        'boys' => 0,
                        'girls' => 0
                    ];
                }
                
                $classStats[$className]['total']++;
                if ($isBoy) {
                    $classStats[$className]['boys']++;
                } else {
                    $classStats[$className]['girls']++;
                }
            }
            
            ksort($classStats);
            
            // Calculate Daily Charts Data
            $currentMonth = date('Y-m');
            $daysInMonth = (int)date('t');
            
            for ($i = 1; $i <= $daysInMonth; $i++) {
                $dailyChartData['labels'][] = (string)$i;
                $dailyChartData['attendance'][$i] = 0;
                $dailyChartData['milk'][$i] = 0;
                $dailyChartData['lunch'][$i] = 0;
                $dailyChartData['toothbrush'][$i] = 0;
            }

            $academicYearModel = new AcademicYear();
            $currentTerm = $academicYearModel->getCurrent();
            
            if ($currentTerm) {
                $year = $currentTerm['year'];
                $semester = $currentTerm['semester'];
                
                $attendanceModel = new Attendance();
                $milkModel = new Milk();
                $lunchModel = new Lunch();
                $toothbrushModel = new Toothbrush();
                
                $attRecords = $attendanceModel->findAllByMonth($year, $semester, $currentMonth);
                $milkRecords = $milkModel->findAllByMonth($year, $semester, $currentMonth);
                $lunchRecords = $lunchModel->findAllByMonth($year, $semester, $currentMonth);
                $tbRecords = $toothbrushModel->findAllByMonth($year, $semester, $currentMonth);
                
                $processRecords = function($records, &$chartData) {
                    foreach ($records as $doc) {
                        if (isset($doc['records']) && is_array($doc['records'])) {
                            foreach ($doc['records'] as $studentId => $days) {
                                foreach ($days as $day => $val) {
                                    if ($val === '/') {
                                        $chartData[(int)$day]++;
                                    }
                                }
                            }
                        }
                    }
                };
                
                $processRecords($attRecords, $dailyChartData['attendance']);
                $processRecords($milkRecords, $dailyChartData['milk']);
                $processRecords($lunchRecords, $dailyChartData['lunch']);
                $processRecords($tbRecords, $dailyChartData['toothbrush']);
            }
            
            $dailyChartData['attendance'] = array_values($dailyChartData['attendance']);
            $dailyChartData['milk'] = array_values($dailyChartData['milk']);
            $dailyChartData['lunch'] = array_values($dailyChartData['lunch']);
            $dailyChartData['toothbrush'] = array_values($dailyChartData['toothbrush']);
        }

        $pageTitle = 'ยินดีต้อนรับ';
        $content = BASE_PATH . '/views/home/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    public function waiting(): void
    {
        Auth::requireLogin();
        if (Auth::isApproved()) {
            header('Location: ' . BASE_URL . '/');
            exit;
        }

        $pageTitle = 'รอการอนุมัติ';
        $content = BASE_PATH . '/views/home/waiting.php';
        require BASE_PATH . '/views/layouts/main.php';
    }
}
