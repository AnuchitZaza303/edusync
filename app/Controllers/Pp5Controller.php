<?php
/**
 * EduSync - Controller: Pp5Controller
 * จัดการระบบแบบบันทึกผลการพัฒนาคุณภาพผู้เรียน (ปพ.5)
 * ส่วนการประเมินคุณลักษณะอันพึงประสงค์ 8 ประการ ตามหลักสูตรแกนกลาง 2551 (ฉบับปรับปรุง 2560)
 * สงวนสิทธิ์สำหรับครูประจำชั้นที่ได้รับมอบหมายดูแลห้องเรียน และผู้ดูแลระบบเท่านั้น
 */

namespace App\Controllers;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Models\SystemSetting;
use App\Models\CharacteristicIndicator;
use App\Models\ReadingAnalysisIndicator;
use App\Models\Pp5Assessment;
use App\Models\Pp5ReadingAssessment;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\CustomHoliday;
use App\Models\SubjectScore;
use App\Helpers\ThaiHolidayHelper;
use App\Middleware\Auth;
use Exception;

class Pp5Controller
{
    private Classroom $classroomModel;
    private Student $studentModel;
    private Subject $subjectModel;
    private User $userModel;
    private CharacteristicIndicator $charModel;
    private ReadingAnalysisIndicator $readingModel;
    private Pp5Assessment $pp5Model;
    private Pp5ReadingAssessment $pp5ReadingModel;
    private AcademicYear $academicYearModel;
    private Attendance $attendanceModel;
    private CustomHoliday $customHolidayModel;
    private SubjectScore $subjectScoreModel;

    public function __construct()
    {
        // บังคับสิทธิ์เฉพาะครูประจำชั้นหรือผู้ดูแลระบบเท่านั้น
        Auth::requireHomeroomTeacher();

        $this->classroomModel = new Classroom();
        $this->studentModel = new Student();
        $this->subjectModel = new Subject();
        $this->userModel = new User();
        $this->charModel = new CharacteristicIndicator();
        $this->readingModel = new ReadingAnalysisIndicator();
        $this->pp5Model = new Pp5Assessment();
        $this->pp5ReadingModel = new Pp5ReadingAssessment();
        $this->academicYearModel = new AcademicYear();
        $this->attendanceModel = new Attendance();
        $this->customHolidayModel = new CustomHoliday();
        $this->subjectScoreModel = new SubjectScore();
    }

    /**
     * หน้าหลัก ปพ.5 บันทึกและสรุปผลการประเมินคุณลักษณะอันพึงประสงค์
     */
    public function index(): void
    {
        $user = Auth::user();
        $userId = (string) $user['id'];
        $isAdmin = Auth::isAdmin();

        // ดึงรายการห้องเรียนที่ผู้ใช้ได้รับมอบหมาย
        if ($isAdmin) {
            // แอดมินสามารถดูและประเมินได้ทุกห้องเรียน
            $assignedClassrooms = $this->classroomModel->findAll();
        } else {
            // ครูทั่วไปดูได้เฉพาะห้องที่ตนเองเป็นครูประจำชั้น
            $assignedClassrooms = $this->classroomModel->findByTeacher($userId);
        }

        if (empty($assignedClassrooms)) {
            $_SESSION['error'] = 'คุณยังไม่ได้รับมอบหมายให้เป็นครูประจำชั้นในห้องเรียนใด';
            header('Location: ' . BASE_URL . '/dashboard');
            exit;
        }

        // ปีการศึกษาและภาคเรียน
        $currentTerm = $this->academicYearModel->getCurrent();
        $academicYears = $this->academicYearModel->findAll();

        $selectedYear = trim($_GET['year'] ?? ($currentTerm['year'] ?? '2569'));
        $selectedSemester = trim($_GET['semester'] ?? ($currentTerm['semester'] ?? '1'));

        // เลือกห้องเรียน
        $selectedClassroomId = trim($_GET['classroom_id'] ?? '');
        $selectedClassroom = null;

        if (!empty($selectedClassroomId)) {
            foreach ($assignedClassrooms as $c) {
                if ((string)$c['_id'] === $selectedClassroomId) {
                    $selectedClassroom = $c;
                    break;
                }
            }
        }

        // หากไม่ได้ระบุ หรือไม่มีในสิทธิ์ ให้เลือกห้องแรกในรายการ
        if (!$selectedClassroom) {
            $selectedClassroom = $assignedClassrooms[0];
            $selectedClassroomId = (string) $selectedClassroom['_id'];
        }

        $level = $selectedClassroom['level'] ?? '';
        $room = $selectedClassroom['room'] ?? '';

        // ดึงนักเรียนในห้องเรียนนี้
        $allStudents = $this->studentModel->findAll();
        $students = [];

        foreach ($allStudents as $st) {
            $stClass = $st['class'] ?? '';
            $stRoom = $st['raw_data']['ห้อง'] ?? ($st['room'] ?? '');
            
            // กรองตามชั้นและห้อง
            if ($stClass === $level && (string)$stRoom === (string)$room) {
                $students[] = $st;
            }
        }

        // เรียงลำดับนักเรียนตามเลขที่ หรือรหัสนักเรียน
        usort($students, function ($a, $b) {
            $codeA = $a['student_id'] ?? '';
            $codeB = $b['student_id'] ?? '';
            return strcmp($codeA, $codeB);
        });

        // ดึงผลการประเมินที่มีอยู่เดิม (คุณลักษณะ 8 ประการ)
        $existingAssessments = $this->pp5Model->findByClassroom($level, $room, $selectedYear, $selectedSemester);
        $characteristics = $this->charModel->getAll();
        $summary = $this->pp5Model->getSummary($level, $room, $selectedYear, $selectedSemester);

        // ดึงผลการประเมินการอ่าน คิดวิเคราะห์ และเขียน (5 ตัวชี้วัด)
        $existingReadingAssessments = $this->pp5ReadingModel->findByClassroom($level, $room, $selectedYear, $selectedSemester);
        $readingIndicators = $this->readingModel->getAll();
        $readingSummary = $this->pp5ReadingModel->getSummary($level, $room, $selectedYear, $selectedSemester);

        // ดึงการตั้งค่าข้อมูลโรงเรียนและผู้บริหาร
        $settings = SystemSetting::getAll();

        // ดึงโครงสร้างรายวิชาสำหรับระดับชั้นนี้
        $levelKey = (str_starts_with($level, 'ป.') || str_starts_with($level, 'อ.')) ? $level : "ป.{$level}";
        $classSubjects = $this->subjectModel->findAll($levelKey, $selectedYear, 'all');
        if (empty($classSubjects)) {
            $classSubjects = $this->subjectModel->findAll($levelKey);
        }
        $academicSubjects = array_values(array_filter($classSubjects, function ($s) {
            return ($s['type'] ?? '') !== Subject::TYPE_ACTIVITY && ($s['learning_area'] ?? '') !== 'กิจกรรมพัฒนาผู้เรียน';
        }));

        // สรุปจำนวนนักเรียนชาย/หญิง
        $maleCount = 0;
        $femaleCount = 0;
        foreach ($students as $st) {
            $gender = $st['gender'] ?? ($st['raw_data']['เพศ'] ?? '');
            $pfx = $st['prefix'] ?? ($st['raw_data']['คำนำหน้าชื่อ'] ?? '');
            if ($gender === 'ชาย' || $pfx === 'เด็กชาย' || $pfx === 'นาย') {
                $maleCount++;
            } else {
                $femaleCount++;
            }
        }

        // ชื่อครูประจำชั้น (รองรับ 2 คน)
        $homeroomTeacherName = '';
        $homeroomTeacherName2 = '';
        if (!empty($selectedClassroom['teacher_id'])) {
            $tUser = $this->userModel->findById((string)$selectedClassroom['teacher_id']);
            if ($tUser) {
                $p = $tUser['prefix'] ?? '';
                $homeroomTeacherName = trim("{$p} {$tUser['first_name']} {$tUser['last_name']}");
            }
        }
        if (!empty($selectedClassroom['teacher_id_2'])) {
            $tUser2 = $this->userModel->findById((string)$selectedClassroom['teacher_id_2']);
            if ($tUser2) {
                $p = $tUser2['prefix'] ?? '';
                $homeroomTeacherName2 = trim("{$p} {$tUser2['first_name']} {$tUser2['last_name']}");
            }
        }
        // ถ้าไม่มีครูประจำชั้นเลย ใช้ชื่อผู้ใช้ปัจจุบัน
        if (empty($homeroomTeacherName) && empty($homeroomTeacherName2)) {
            $currName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            if ($currName !== 'ผู้ดูแล ระบบ') {
                $p = $user['prefix'] ?? '';
                $homeroomTeacherName = trim("{$p} {$currName}");
            } else {
                $homeroomTeacherName = '';
            }
        }

        // ชื่อหัวหน้างานวิชาการ
        $academicHeadName = $settings['academic_head_name'] ?? '';

        // ข้อมูลผู้อำนวยการ
        $directorName = $settings['director_name'] ?? '';
        $directorPosition = $settings['director_position'] ?? '';
        $directorActing = ($settings['director_acting'] ?? '') === '1';
        $directorActingPosition = $settings['director_acting_position'] ?? '';

        // แปลงชื่อระดับชั้นเต็ม
        $levelDisplayMap = [
            'ป.1' => 'ประถมศึกษาปีที่ 1',
            'ป.2' => 'ประถมศึกษาปีที่ 2',
            'ป.3' => 'ประถมศึกษาปีที่ 3',
            'ป.4' => 'ประถมศึกษาปีที่ 4',
            'ป.5' => 'ประถมศึกษาปีที่ 5',
            'ป.6' => 'ประถมศึกษาปีที่ 6',
            'อ.2' => 'อนุบาลปีที่ 2',
            'อ.3' => 'อนุบาลปีที่ 3',
            '1'   => 'ประถมศึกษาปีที่ 1',
            '2'   => 'ประถมศึกษาปีที่ 2',
            '3'   => 'ประถมศึกษาปีที่ 3',
            '4'   => 'ประถมศึกษาปีที่ 4',
            '5'   => 'ประถมศึกษาปีที่ 5',
            '6'   => 'ประถมศึกษาปีที่ 6',
        ];
        $fullLevelName = $levelDisplayMap[$level] ?? (strpos($level, 'ป.') !== false ? str_replace('ป.', 'ประถมศึกษาปีที่ ', $level) : (strpos($level, 'อ.') !== false ? str_replace('อ.', 'อนุบาลปีที่ ', $level) : "ชั้น {$level}"));

        // แท็บที่เลือกใช้งาน ('cover', 'attendance', 'scores', 'characteristic', 'reading' หรือ 'report') - ค่าเริ่มต้นคือ 'cover' (หน้าแรกของ ปพ.5)
        $activeTab = trim($_GET['tab'] ?? 'cover');
        if ($activeTab === 'score') {
            $activeTab = 'scores';
        }
        if (!in_array($activeTab, ['cover', 'attendance', 'scores', 'characteristic', 'reading', 'report'])) {
            $activeTab = 'cover';
        }

        // ── ข้อมูลบันทึกเวลาเรียน (ดึงอัตโนมัติจากธุรการชั้นเรียน) ───────────────
        $attendanceSemesterRecords = [];
        $attendanceRecordedMonths = [];
        $attendanceAvailableMonths = [];
        $attendanceSelectedMonth = '';
        $attendanceDaysData = [];
        $attendanceHolidays = [];
        $attendanceMonthlyRecords = [];
        $attendanceStudentStats = [];
        $attendanceClassSummary = [];
        $attendanceSemesterSummary = [];

        // ค้นหาข้อมูลปีการศึกษาเพื่อดึงช่วงวันที่เริ่มต้น-สิ้นสุดเทอม
        $selectedTermRecord = null;
        foreach ($academicYears as $ay) {
            if (($ay['year'] ?? '') === $selectedYear && ($ay['semester'] ?? '') === $selectedSemester) {
                $selectedTermRecord = $ay;
                break;
            }
        }
        $termStartDate = $selectedTermRecord['start_date'] ?? null;
        $termEndDate = $selectedTermRecord['end_date'] ?? null;

        // คำนวณปี ค.ศ.
        $ceYear = (int)$selectedYear - 543;
        if ($ceYear < 2000 || $ceYear > 2100) {
            $ceYear = (int)date('Y');
        }

        $thaiMonthNames = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
        ];
        $thaiShortMonths = [
            1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
            5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
            9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
        ];

        // เดือนตามภาคเรียน (ภาค 1: พ.ค. - ต.ค., ภาค 2: พ.ย. - มี.ค./เม.ย.)
        if ($selectedSemester === '2') {
            $termMonthList = [
                sprintf('%04d-11', $ceYear),
                sprintf('%04d-12', $ceYear),
                sprintf('%04d-01', $ceYear + 1),
                sprintf('%04d-02', $ceYear + 1),
                sprintf('%04d-03', $ceYear + 1),
                sprintf('%04d-04', $ceYear + 1),
            ];
        } else {
            // ภาค 1 หรือตลอดปี
            $termMonthList = [
                sprintf('%04d-05', $ceYear),
                sprintf('%04d-06', $ceYear),
                sprintf('%04d-07', $ceYear),
                sprintf('%04d-08', $ceYear),
                sprintf('%04d-09', $ceYear),
                sprintf('%04d-10', $ceYear),
            ];
        }

        // ดึงบันทึกเวลาเรียนทั้งหมดในภาคเรียนนี้จากระบบธุรการ
        $allSemesterDocs = $this->attendanceModel->findSemesterRecords($selectedClassroomId, $selectedYear, $selectedSemester);
        foreach ($allSemesterDocs as $doc) {
            $ym = $doc['year_month'] ?? '';
            if ($ym) {
                $attendanceRecordedMonths[] = $ym;
                $attendanceSemesterRecords[$ym] = (array)($doc['records'] ?? []);
            }
        }

        // สร้างรายการเดือนพร้อมสถานะข้อมูล
        foreach ($termMonthList as $ym) {
            $parts = explode('-', $ym);
            $y = (int)$parts[0];
            $m = (int)$parts[1];
            $yThai = $y + 543;
            $hasData = in_array($ym, $attendanceRecordedMonths);
            $attendanceAvailableMonths[] = [
                'year_month' => $ym,
                'name' => ($thaiMonthNames[$m] ?? '') . ' ' . $yThai,
                'short_name' => ($thaiShortMonths[$m] ?? '') . ' ' . substr((string)$yThai, 2),
                'month' => $m,
                'year' => $y,
                'has_data' => $hasData,
                'records_count' => $hasData ? count((array)$attendanceSemesterRecords[$ym]) : 0
            ];
        }

        // เดือนที่เลือกแสดงผล
        $requestedMonth = trim($_GET['month'] ?? '');
        if (!empty($requestedMonth)) {
            $attendanceSelectedMonth = $requestedMonth;
        } else {
            $currentYm = date('Y-m');
            if (in_array($currentYm, $attendanceRecordedMonths)) {
                $attendanceSelectedMonth = $currentYm;
            } elseif (!empty($attendanceRecordedMonths)) {
                // เลือกเดือนล่าสุดที่มีการบันทึก
                $attendanceSelectedMonth = end($attendanceRecordedMonths);
            } else {
                $attendanceSelectedMonth = $termMonthList[0] ?? date('Y-m');
            }
        }

        // คำนวณวันในเดือนที่เลือก และข้อมูลการมาเรียน
        $mParts = explode('-', $attendanceSelectedMonth);
        $attYear = (int)($mParts[0] ?? date('Y'));
        $attMonth = (int)($mParts[1] ?? date('m'));
        $daysInMonth = (int) date('t', mktime(0, 0, 0, $attMonth, 1, $attYear));

        // ดึงวันหยุดราชการและวันหยุดโรงเรียน
        $customHolidays = $this->customHolidayModel->getHolidays($attYear, $attMonth);
        $attendanceHolidays = ThaiHolidayHelper::getHolidaysForMonth($attYear, $attMonth, $customHolidays);

        // ดึงบันทึกของเดือนที่เลือก
        $currentMonthRecords = $attendanceSemesterRecords[$attendanceSelectedMonth] ?? null;
        if ($currentMonthRecords === null) {
            $mDoc = $this->attendanceModel->findMonthlyRecord($selectedClassroomId, $selectedYear, $selectedSemester, $attendanceSelectedMonth);
            $currentMonthRecords = $mDoc ? (array)($mDoc['records'] ?? []) : [];
        }

        // จัดเตรียมข้อมูลของแต่ละวันในเดือน (วันในสัปดาห์, วันหยุด, วันเปิดเรียน)
        $thaiDays = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'];
        $attendanceDaysData = [];
        $totalOpenedDays = 0;

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $ts = mktime(0, 0, 0, $attMonth, $d, $attYear);
            $dayOfWeek = (int)date('w', $ts);
            $dateStr = sprintf('%04d-%02d-%02d', $attYear, $attMonth, $d);
            $isWeekend = ($dayOfWeek === 0 || $dayOfWeek === 6);
            $holidayName = $attendanceHolidays[$d] ?? '';

            $outOfTerm = false;
            if (!empty($termStartDate) && $dateStr < $termStartDate) $outOfTerm = true;
            if (!empty($termEndDate) && $dateStr > $termEndDate) $outOfTerm = true;

            if ($outOfTerm && empty($holidayName)) {
                $holidayName = 'ปิดเทอม';
            }

            $isLocked = ($isWeekend || !empty($holidayName) || $outOfTerm);
            if (!$isLocked) {
                $totalOpenedDays++;
            }

            $attendanceDaysData[$d] = [
                'day' => $d,
                'day_of_week' => $dayOfWeek,
                'day_name' => $thaiDays[$dayOfWeek],
                'is_weekend' => $isWeekend,
                'holiday_name' => $holidayName,
                'out_of_term' => $outOfTerm,
                'is_locked' => $isLocked,
                'date_str' => $dateStr
            ];
        }

        // สรุปข้อมูลรายบุคคลสำหรับเดือนที่เลือก
        $totalPresentAll = 0;
        $totalLeaveAll = 0;
        $totalSickAll = 0;
        $totalAbsentAll = 0;
        $totalLateAll = 0;
        $dailyPresentCounts = array_fill(1, $daysInMonth, 0);
        $dailyAbsentCounts = array_fill(1, $daysInMonth, 0);

        foreach ($students as $st) {
            $sid = (string)$st['_id'];
            $stRecs = isset($currentMonthRecords[$sid]) ? (array)$currentMonthRecords[$sid] : [];
            
            $present = 0;
            $leave = 0;
            $sick = 0;
            $absent = 0;
            $late = 0;

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $val = trim((string)($stRecs[$d] ?? ''));
                if ($val === '/') {
                    $present++;
                    $dailyPresentCounts[$d]++;
                } elseif ($val === 'ล') {
                    $leave++;
                } elseif ($val === 'ป') {
                    $sick++;
                } elseif ($val === 'ข') {
                    $absent++;
                    $dailyAbsentCounts[$d]++;
                } elseif ($val === 'ส') {
                    $late++;
                    $dailyPresentCounts[$d]++;
                }
            }

            $totalAttended = $present + $late;
            $pct = $totalOpenedDays > 0 ? round(($totalAttended / $totalOpenedDays) * 100, 1) : 0;

            $attendanceStudentStats[$sid] = [
                'records' => $stRecs,
                'present' => $present,
                'leave' => $leave,
                'sick' => $sick,
                'absent' => $absent,
                'late' => $late,
                'total_attended' => $totalAttended,
                'total_opened' => $totalOpenedDays,
                'percent' => $pct
            ];

            $totalPresentAll += $present;
            $totalLeaveAll += $leave;
            $totalSickAll += $sick;
            $totalAbsentAll += $absent;
            $totalLateAll += $late;
        }

        $studentCount = count($students);
        $maxPossibleAttendance = $studentCount * $totalOpenedDays;
        $classAverageAttendancePct = $maxPossibleAttendance > 0 ? round((($totalPresentAll + $totalLateAll) / $maxPossibleAttendance) * 100, 1) : 0;

        $attendanceClassSummary = [
            'total_students' => $studentCount,
            'total_opened_days' => $totalOpenedDays,
            'total_present' => $totalPresentAll,
            'total_leave' => $totalLeaveAll,
            'total_sick' => $totalSickAll,
            'total_absent' => $totalAbsentAll,
            'total_late' => $totalLateAll,
            'average_percent' => $classAverageAttendancePct,
            'daily_present' => $dailyPresentCounts,
            'daily_absent' => $dailyAbsentCounts,
        ];

        // คำนวณสรุปเวลาเรียนตลอดภาคเรียน (Semester Summary)
        $attendanceSemesterSummary = [
            'months' => [],
            'students' => [],
            'grand_opened_days' => 0,
        ];

        $semesterTotalOpenedDays = 0;
        foreach ($attendanceAvailableMonths as $mInfo) {
            $ym = $mInfo['year_month'];
            $y = $mInfo['year'];
            $m = $mInfo['month'];
            $dim = (int) date('t', mktime(0, 0, 0, (int)$m, 1, (int)$y));
            $cHol = $this->customHolidayModel->getHolidays($y, $m);
            $mHol = ThaiHolidayHelper::getHolidaysForMonth($y, $m, $cHol);
            
            $mOpened = 0;
            $monthDates = [];
            for ($d = 1; $d <= $dim; $d++) {
                $ts = mktime(0, 0, 0, $m, $d, $y);
                $dow = (int)date('w', $ts);
                $dStr = sprintf('%04d-%02d-%02d', $y, $m, $d);
                $isWk = ($dow === 0 || $dow === 6);
                $isH = !empty($mHol[$d]);
                $isOot = false;
                if (!empty($termStartDate) && $dStr < $termStartDate) $isOot = true;
                if (!empty($termEndDate) && $dStr > $termEndDate) $isOot = true;
                if (!$isWk && !$isH && !$isOot) {
                    $mOpened++;
                }
                $monthDates[$d] = [
                    'is_weekend' => $isWk,
                    'is_holiday' => $isH,
                    'is_out_of_term' => $isOot,
                    'date_str' => $dStr
                ];
            }
            $semesterTotalOpenedDays += $mOpened;
            $attendanceSemesterSummary['months'][$ym] = [
                'name' => $mInfo['name'],
                'short_name' => $mInfo['short_name'],
                'opened_days' => $mOpened,
                'has_data' => $mInfo['has_data'],
                'dates' => $monthDates
            ];
        }
        $attendanceSemesterSummary['grand_opened_days'] = $semesterTotalOpenedDays;

        foreach ($students as $st) {
            $sid = (string)$st['_id'];
            $studentTotalAttended = 0;
            $monthBreakdowns = [];

            foreach ($attendanceAvailableMonths as $mInfo) {
                $ym = $mInfo['year_month'];
                $monthRecs = isset($attendanceSemesterRecords[$ym][$sid]) ? (array)$attendanceSemesterRecords[$ym][$sid] : [];
                $mPres = 0;
                $mLate = 0;
                $mLeave = 0;
                $mSick = 0;
                $mAbs = 0;
                $mAct = 0;
                foreach ($monthRecs as $d => $v) {
                    $v = trim((string)$v);
                    if ($v === '/') $mPres++;
                    elseif ($v === 'ส') $mLate++;
                    elseif ($v === 'ล') $mLeave++;
                    elseif ($v === 'ป') $mSick++;
                    elseif ($v === 'ข') $mAbs++;
                    elseif ($v === '%') $mAct++;
                }
                $mAtt = $mPres + $mLate + $mAct;
                $studentTotalAttended += $mAtt;
                $monthBreakdowns[$ym] = [
                    'present' => $mPres,
                    'late' => $mLate,
                    'leave' => $mLeave,
                    'sick' => $mSick,
                    'absent' => $mAbs,
                    'activity' => $mAct,
                    'attended' => $mAtt,
                    'opened' => $attendanceSemesterSummary['months'][$ym]['opened_days'] ?? 0
                ];
            }

            $overallPct = $semesterTotalOpenedDays > 0 ? round(($studentTotalAttended / $semesterTotalOpenedDays) * 100, 1) : 0;
            $isPassed = $overallPct >= 80.0;

            $attendanceSemesterSummary['students'][$sid] = [
                'student' => $st,
                'months' => $monthBreakdowns,
                'total_attended' => $studentTotalAttended,
                'total_opened' => $semesterTotalOpenedDays,
                'overall_percent' => $overallPct,
                'is_passed' => $isPassed
            ];
        }

        // ── ข้อมูลคะแนนรายวิชา (Subject Scores) ──────────────────────────────
        $gradeableSubjects = !empty($academicSubjects) ? $academicSubjects : $classSubjects;
        $subjectScoreSummaries = $this->subjectScoreModel->getAllSummariesForClassroom(
            $selectedClassroomId,
            $selectedYear,
            $selectedSemester
        );

        $selectedSubjectId = trim($_GET['subject_id'] ?? '');
        $currentSubject = null;
        $subjectScoreDoc = null;
        $subjectIndicators = [];
        $studentSubjectScores = [];
        $midtermRatio = 70;
        $finalRatio = 30;

        if (!empty($selectedSubjectId)) {
            $currentSubject = $this->subjectModel->findById($selectedSubjectId);
            if ($currentSubject) {
                $midtermRatio = (int) ($currentSubject['ratio_midterm'] ?? 70);
                $finalRatio = (int) ($currentSubject['ratio_final'] ?? 30);
                if ($midtermRatio <= 0) $midtermRatio = 70;
                if ($finalRatio <= 0) $finalRatio = 30;

                $subjectScoreDoc = $this->subjectScoreModel->getRecord(
                    $selectedSubjectId,
                    $selectedClassroomId,
                    $selectedYear,
                    $selectedSemester
                );

                if (!empty($subjectScoreDoc['indicators'])) {
                    $subjectIndicators = $subjectScoreDoc['indicators'];
                } else {
                    $subjectIndicators = SubjectScore::getDefaultIndicators($midtermRatio);
                }

                $studentSubjectScores = $subjectScoreDoc['scores'] ?? [];
            }
        }

        $qualityLevels = CharacteristicIndicator::QUALITY_LEVELS;

        $pageTitle = 'ปพ.5 - สมุดบันทึกผลการพัฒนาคุณภาพผู้เรียน (' . $level . '/' . $room . ')';
        $content = BASE_PATH . '/views/pp5/index.php';
        require BASE_PATH . '/views/layouts/main.php';
    }

    /**
     * บันทึกคะแนนประเมินรายบุคคล (AJAX)
     */
    public function save(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $user = Auth::user();
        $studentId = trim($_POST['student_id'] ?? '');
        $scores = $_POST['scores'] ?? [];
        $evalType = trim($_POST['eval_type'] ?? ($_POST['type'] ?? 'characteristic'));
        $isReading = ($evalType === 'reading' || $evalType === 'reading_analysis');

        if (empty($studentId)) {
            echo json_encode(['success' => false, 'message' => 'ไม่ระบุรหัสนักเรียน']);
            return;
        }

        $data = [
            'student_id'    => $studentId,
            'student_code'  => trim($_POST['student_code'] ?? ''),
            'student_name'  => trim($_POST['student_name'] ?? ''),
            'class'         => trim($_POST['class'] ?? ''),
            'room'          => trim($_POST['room'] ?? ''),
            'classroom_id'  => trim($_POST['classroom_id'] ?? ''),
            'academic_year' => trim($_POST['academic_year'] ?? '2569'),
            'semester'      => trim($_POST['semester'] ?? '1'),
            'scores'        => $scores,
            'notes'         => trim($_POST['notes'] ?? ''),
            'assessed_by'   => (string) $user['id'],
            'assessed_name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))
        ];

        if ($isReading) {
            $ok = $this->pp5ReadingModel->saveAssessment($data);
            if ($ok) {
                // คำนวณคะแนนเฉลี่ย 5 ข้อ (ข้ามค่า -1 = รอการประเมิน)
                $cleanScores = [];
                for ($i = 1; $i <= 5; $i++) {
                    $v = (int) ($scores["rw_{$i}"] ?? -1);
                    if ($v >= 0) $cleanScores[] = $v;
                }
                if (empty($cleanScores)) {
                    echo json_encode([
                        'success'           => true,
                        'message'           => 'บันทึกสถานะรอการประเมิน เรียบร้อยแล้ว',
                        'average_score'     => -1,
                        'quality_level'     => 'รอการประเมิน',
                        'quality_grade'     => -1,
                        'evaluation_result' => 'รอการประเมิน',
                        'badge'             => 'bg-gray-100 text-gray-500 border-gray-300'
                    ]);
                } else {
                    $avg = round(array_sum($cleanScores) / count($cleanScores), 2);
                    $eval = ReadingAnalysisIndicator::evaluateQuality($avg);

                    echo json_encode([
                        'success'           => true,
                        'message'           => 'บันทึกคะแนนการอ่าน คิดวิเคราะห์ และเขียน เรียบร้อยแล้ว',
                        'average_score'     => $avg,
                        'quality_level'     => $eval['label'],
                        'quality_grade'     => $eval['level'],
                        'evaluation_result' => $eval['evaluation_result'],
                        'badge'             => $eval['badge']
                    ]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่สามารถบันทึกข้อมูลการอ่าน คิดวิเคราะห์ และเขียนได้']);
            }
        } else {
            $ok = $this->pp5Model->saveAssessment($data);
            if ($ok) {
                // คำนวณคะแนนเฉลี่ย 8 ข้อ (ข้ามค่า -1 = รอการประเมิน)
                $cleanScores = [];
                for ($i = 1; $i <= 8; $i++) {
                    $v = (int) ($scores["char_{$i}"] ?? -1);
                    if ($v >= 0) $cleanScores[] = $v;
                }
                if (empty($cleanScores)) {
                    echo json_encode([
                        'success'           => true,
                        'message'           => 'บันทึกสถานะรอการประเมิน เรียบร้อยแล้ว',
                        'average_score'     => -1,
                        'quality_level'     => 'รอการประเมิน',
                        'quality_grade'     => -1,
                        'evaluation_result' => 'รอการประเมิน',
                        'badge'             => 'bg-gray-100 text-gray-500 border-gray-300'
                    ]);
                } else {
                    $avg = round(array_sum($cleanScores) / count($cleanScores), 2);
                    $eval = CharacteristicIndicator::evaluateQuality($avg);

                    echo json_encode([
                        'success'           => true,
                        'message'           => 'บันทึกคะแนนคุณลักษณะอันพึงประสงค์ เรียบร้อยแล้ว',
                        'average_score'     => $avg,
                        'quality_level'     => $eval['label'],
                        'quality_grade'     => $eval['level'],
                        'evaluation_result' => $eval['evaluation_result'],
                        'badge'             => $eval['badge']
                    ]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'ไม่สามารถบันทึกข้อมูลคุณลักษณะอันพึงประสงค์ได้']);
            }
        }
    }

    /**
     * บันทึกคะแนนทั้งห้องเรียนพร้อมกัน (Batch Save AJAX)
     */
    public function saveBatch(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $user = Auth::user();
        $class = trim($_POST['class'] ?? '');
        $room = trim($_POST['room'] ?? '');
        $year = trim($_POST['academic_year'] ?? '2569');
        $semester = trim($_POST['semester'] ?? '1');
        $evalType = trim($_POST['eval_type'] ?? ($_POST['type'] ?? 'characteristic'));
        $isReading = ($evalType === 'reading' || $evalType === 'reading_analysis');
        $records = $_POST['records'] ?? [];

        if (is_string($records)) {
            $records = json_decode($records, true) ?: [];
        }

        if (empty($records)) {
            echo json_encode(['success' => false, 'message' => 'ไม่มีข้อมูลคะแนนที่ต้องการบันทึก']);
            return;
        }

        $assessor = [
            'id'   => (string) $user['id'],
            'name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))
        ];

        if ($isReading) {
            $res = $this->pp5ReadingModel->saveBatch($records, $class, $room, $year, $semester, $assessor);
            $summary = $this->pp5ReadingModel->getSummary($class, $room, $year, $semester);

            echo json_encode([
                'success' => true,
                'message' => "บันทึกผลการประเมินการอ่าน คิดวิเคราะห์ และเขียน สำเร็จ {$res['saved']} รายการ",
                'summary' => $summary
            ]);
        } else {
            $res = $this->pp5Model->saveBatch($records, $class, $room, $year, $semester, $assessor);
            $summary = $this->pp5Model->getSummary($class, $room, $year, $semester);

            echo json_encode([
                'success' => true,
                'message' => "บันทึกผลการประเมินคุณลักษณะอันพึงประสงค์ สำเร็จ {$res['saved']} รายการ",
                'summary' => $summary
            ]);
        }
    }

    /**
     * บันทึกคะแนนรายวิชาทั้งห้อง (AJAX)
     */
    public function saveSubjectScores(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $user = Auth::user();
        $subjectId = trim($_POST['subject_id'] ?? '');
        $classroomId = trim($_POST['classroom_id'] ?? '');
        $year = trim($_POST['academic_year'] ?? '2569');
        $semester = trim($_POST['semester'] ?? '1');
        $scoresRaw = $_POST['scores'] ?? [];

        if (is_string($scoresRaw)) {
            $scoresRaw = json_decode($scoresRaw, true) ?: [];
        }

        if (empty($subjectId) || empty($classroomId)) {
            echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วน (ไม่พบรหัสวิชาหรือห้องเรียน)']);
            return;
        }

        $subject = $this->subjectModel->findById($subjectId);
        if (!$subject) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลรายวิชา']);
            return;
        }

        $midtermRatio = (int) ($subject['ratio_midterm'] ?? 70);
        $finalRatio = (int) ($subject['ratio_final'] ?? 30);
        if ($midtermRatio <= 0) $midtermRatio = 70;
        if ($finalRatio <= 0) $finalRatio = 30;

        // ดึงตัวชี้วัดที่มีอยู่
        $existing = $this->subjectScoreModel->getRecord($subjectId, $classroomId, $year, $semester);
        $indicators = $existing['indicators'] ?? SubjectScore::getDefaultIndicators($midtermRatio);

        // จัดการและคำนวณคะแนนนักเรียนแต่ละคน
        $cleanedScores = [];
        $totalGraded = 0;
        $totalSum = 0;

        foreach ($scoresRaw as $sid => $sc) {
            $sc = (array) $sc;
            $indicatorsInput = (array) ($sc['indicators'] ?? []);

            $cleanInds = [];
            $indTotal = 0;
            $hasAnyInd = false;

            foreach ($indicators as $ind) {
                $indId = $ind['id'];
                $val = $indicatorsInput[$indId] ?? null;
                if ($val !== '' && $val !== null && is_numeric($val)) {
                    $cleanVal = min((float) $val, (float) ($ind['max_score'] ?? 100));
                    $cleanInds[$indId] = $cleanVal;
                    $indTotal += $cleanVal;
                    $hasAnyInd = true;
                } else {
                    $cleanInds[$indId] = null;
                }
            }

            $finalExam = null;
            if (isset($sc['final_exam']) && $sc['final_exam'] !== '' && $sc['final_exam'] !== null && is_numeric($sc['final_exam'])) {
                $finalExam = min((float) $sc['final_exam'], (float) $finalRatio);
            }

            $totalScore = null;
            $gradeInfo = null;

            if ($hasAnyInd || $finalExam !== null) {
                $calcTotal = $indTotal + ($finalExam ?? 0);
                $totalScore = round($calcTotal, 1);
                $gradeInfo = SubjectScore::calculateGrade($totalScore);
                $totalGraded++;
                $totalSum += $totalScore;
            }

            $cleanedScores[$sid] = [
                'indicators'    => $cleanInds,
                'midterm_total' => round($indTotal, 1),
                'final_exam'    => $finalExam,
                'total'         => $totalScore,
                'grade'         => $gradeInfo['grade'] ?? null,
                'grade_label'   => $gradeInfo['label'] ?? null,
                'grade_color'   => $gradeInfo['color'] ?? null,
                'grade_bg'      => $gradeInfo['bg'] ?? null,
                'updated_at'    => date('Y-m-d H:i:s')
            ];
        }

        $dataToSave = [
            'subject_id'    => $subjectId,
            'subject_code'  => $subject['code'] ?? '',
            'subject_name'  => $subject['name'] ?? '',
            'classroom_id'  => $classroomId,
            'academic_year' => $year,
            'semester'      => $semester,
            'indicators'    => $indicators,
            'scores'        => $cleanedScores,
            'teacher_id'    => (string) $user['id'],
            'teacher_name'  => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))
        ];

        $this->subjectScoreModel->saveRecord($subjectId, $classroomId, $year, $semester, $dataToSave);

        $avgScore = $totalGraded > 0 ? round($totalSum / $totalGraded, 1) : 0;
        $overallGrade = SubjectScore::calculateGrade($avgScore);

        echo json_encode([
            'success'      => true,
            'message'      => "บันทึกคะแนนวิชา {$subject['name']} ({$subject['code']}) เรียบร้อยแล้ว ({$totalGraded} คน)",
            'total_graded' => $totalGraded,
            'avg_score'    => $avgScore,
            'grade_info'   => $overallGrade,
            'scores'       => $cleanedScores
        ]);
    }

    /**
     * ตั้งค่าตัวชี้วัดและคะแนนเต็ม (AJAX)
     */
    public function saveSubjectIndicators(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $user = Auth::user();
        $subjectId = trim($_POST['subject_id'] ?? '');
        $classroomId = trim($_POST['classroom_id'] ?? '');
        $year = trim($_POST['academic_year'] ?? '2569');
        $semester = trim($_POST['semester'] ?? '1');
        $indicatorsRaw = $_POST['indicators'] ?? [];

        if (is_string($indicatorsRaw)) {
            $indicatorsRaw = json_decode($indicatorsRaw, true) ?: [];
        }

        if (empty($subjectId) || empty($classroomId)) {
            echo json_encode(['success' => false, 'message' => 'ข้อมูลไม่ครบถ้วน (ไม่พบรหัสวิชาหรือห้องเรียน)']);
            return;
        }

        $subject = $this->subjectModel->findById($subjectId);
        if (!$subject) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลรายวิชา']);
            return;
        }

        $midtermRatio = (int) ($subject['ratio_midterm'] ?? 70);
        if ($midtermRatio <= 0) $midtermRatio = 70;

        // จัดรูปแบบและตรวจสอบตัวชี้วัด
        $cleanedInds = [];
        $sumMax = 0;
        $idx = 1;
        foreach ($indicatorsRaw as $ind) {
            $ind = (array) $ind;
            $name = trim($ind['name'] ?? '');
            if (empty($name)) continue;

            $maxScore = (float) ($ind['max_score'] ?? 0);
            if ($maxScore <= 0) $maxScore = 10;

            $id = trim($ind['id'] ?? "ind_{$idx}");
            if (empty($id)) $id = "ind_{$idx}";

            $code = trim($ind['code'] ?? "ตชว.{$idx}");

            $cleanedInds[] = [
                'id'        => $id,
                'code'      => $code,
                'name'      => $name,
                'max_score' => $maxScore
            ];
            $sumMax += $maxScore;
            $idx++;
        }

        if (empty($cleanedInds)) {
            echo json_encode(['success' => false, 'message' => 'กรุณาระบุตัวชี้วัดอย่างน้อย 1 รายการ']);
            return;
        }

        if ($sumMax > $midtermRatio) {
            echo json_encode([
                'success' => false,
                'message' => "คะแนนเต็มรวมของตัวชี้วัด ({$sumMax} คะแนน) เกินสัดส่วนคะแนนระหว่างเรียนที่ฝ่ายวิชาการกำหนด ({$midtermRatio} คะแนน)"
            ]);
            return;
        }

        // ดึงข้อมูลเดิมเพื่อรักษารายการคะแนนนักเรียนไว้
        $existing = $this->subjectScoreModel->getRecord($subjectId, $classroomId, $year, $semester);
        $scores = $existing['scores'] ?? [];

        $dataToSave = [
            'subject_id'    => $subjectId,
            'subject_code'  => $subject['code'] ?? '',
            'subject_name'  => $subject['name'] ?? '',
            'classroom_id'  => $classroomId,
            'academic_year' => $year,
            'semester'      => $semester,
            'indicators'    => $cleanedInds,
            'scores'        => $scores,
            'teacher_id'    => (string) $user['id'],
            'teacher_name'  => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))
        ];

        $this->subjectScoreModel->saveRecord($subjectId, $classroomId, $year, $semester, $dataToSave);

        echo json_encode([
            'success'     => true,
            'message'     => 'บันทึกโครงสร้างตัวชี้วัดเรียบร้อยแล้ว',
            'indicators'  => $cleanedInds,
            'total_max'   => $sumMax,
            'midterm_max' => $midtermRatio
        ]);
    }

    /**
     * พิมพ์รายงาน ปพ.5
     */
    public function print(): void
    {
        $user = Auth::user();
        
        // อ่าน path แบบ /pp5/print/cover
        // ตัวแปร URL $_SERVER['REQUEST_URI']
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $parts = explode('/', trim($uri, '/'));
        $printIndex = array_search('print', $parts);
        $id = ($printIndex !== false && isset($parts[$printIndex + 1])) ? $parts[$printIndex + 1] : 'cover';
        
        $format = trim($_GET['format'] ?? 'pdf');
        $classroomId = trim($_GET['classroom_id'] ?? '');
        $year = trim($_GET['year'] ?? date('Y')+543);
        $semester = trim($_GET['semester'] ?? '1');

        if (!$classroomId) {
            die('กรุณาระบุห้องเรียน');
        }

        $classroom = $this->classroomModel->findById($classroomId);
        if (!$classroom) {
            die('ไม่พบข้อมูลห้องเรียน');
        }

        $level = $classroom['level'] ?? '';
        $room = $classroom['room'] ?? '';

        $allStudents = $this->studentModel->findAll();
        $students = [];
        $maleCount = 0;
        $femaleCount = 0;

        foreach ($allStudents as $st) {
            $stClass = $st['class'] ?? '';
            $stRoom = $st['raw_data']['ห้อง'] ?? ($st['room'] ?? '');
            
            if ($stClass === $level && (string)$stRoom === (string)$room) {
                $students[] = $st;
                $gender = $st['gender'] ?? ($st['raw_data']['เพศ'] ?? '');
                $pfx = $st['prefix'] ?? ($st['raw_data']['คำนำหน้าชื่อ'] ?? '');
                if ($gender === 'ชาย' || $pfx === 'เด็กชาย' || $pfx === 'นาย') {
                    $maleCount++;
                } else {
                    $femaleCount++;
                }
            }
        }
        $totalStudents = count($students);

        $levelKey = (str_starts_with($level, 'ป.') || str_starts_with($level, 'อ.')) ? $level : "ป.{$level}";
        $classSubjects = $this->subjectModel->findAll($levelKey, $year, 'all');
        if (empty($classSubjects)) {
            $classSubjects = $this->subjectModel->findAll($levelKey);
        }

        $settings = SystemSetting::getAll();
        
        $homeroomTeacherName = '';
        $homeroomTeacherName2 = '';
        if (!empty($classroom['teacher_id'])) {
            $tUser = $this->userModel->findById((string)$classroom['teacher_id']);
            if ($tUser) {
                $p = $tUser['prefix'] ?? '';
                $homeroomTeacherName = trim("{$p} {$tUser['first_name']} {$tUser['last_name']}");
            }
        }
        if (!empty($classroom['teacher_id_2'])) {
            $tUser2 = $this->userModel->findById((string)$classroom['teacher_id_2']);
            if ($tUser2) {
                $p = $tUser2['prefix'] ?? '';
                $homeroomTeacherName2 = trim("{$p} {$tUser2['first_name']} {$tUser2['last_name']}");
            }
        }
        if (empty($homeroomTeacherName) && empty($homeroomTeacherName2)) {
            $currName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            if ($currName !== 'ผู้ดูแล ระบบ') {
                $p = $user['prefix'] ?? '';
                $homeroomTeacherName = trim("{$p} {$currName}");
            } else {
                $homeroomTeacherName = '';
            }
        }

        $academicHeadName = $settings['academic_head_name'] ?? '';
        $directorName = $settings['director_name'] ?? '';
        $directorPosition = $settings['director_position'] ?? '';
        
        $levelDisplayMap = [
            'ป.1' => 'ประถมศึกษาปีที่ 1', 'ป.2' => 'ประถมศึกษาปีที่ 2', 'ป.3' => 'ประถมศึกษาปีที่ 3',
            'ป.4' => 'ประถมศึกษาปีที่ 4', 'ป.5' => 'ประถมศึกษาปีที่ 5', 'ป.6' => 'ประถมศึกษาปีที่ 6',
        ];
        $fullLevelName = $levelDisplayMap[$level] ?? (strpos($level, 'ป.') !== false ? str_replace('ป.', 'ประถมศึกษาปีที่ ', $level) : "ชั้น {$level}");

        $charSummary = $this->pp5Model->getSummary($level, $room, $year, $semester);
        $readingSummary = $this->pp5ReadingModel->getSummary($level, $room, $year, $semester);

        $charLevel3 = $charSummary['quality_counts'][3] ?? 0;
        $charLevel2 = $charSummary['quality_counts'][2] ?? 0;
        $charLevel1 = $charSummary['quality_counts'][1] ?? 0;
        $charLevel0 = $charSummary['quality_counts'][0] ?? 0;

        $readLevel3 = $readingSummary['quality_counts'][3] ?? 0;
        $readLevel2 = $readingSummary['quality_counts'][2] ?? 0;
        $readLevel1 = $readingSummary['quality_counts'][1] ?? 0;
        $readLevel0 = $readingSummary['quality_counts'][0] ?? 0;

        $allowedPrints = ['cover', 'attendance', 'scores', 'activity', 'characteristic', 'competency', 'reading', 'summary'];

        if (in_array($id, $allowedPrints)) {
            if ($id === 'attendance') {
                // Fetch attendance data for the summary
                $termStartDate = $classroom['term_start_date'] ?? '';
                $termEndDate = $classroom['term_end_date'] ?? '';
                
                $termMonthList = ThaiHolidayHelper::getMonthsInTerm($year, $semester, $termStartDate, $termEndDate);
                $thaiMonthNames = [1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม'];
                $thaiShortMonths = [1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.'];

                $attendanceRecordedMonths = [];
                $attendanceSemesterRecords = [];
                $attendanceAvailableMonths = [];

                $allSemesterDocs = $this->attendanceModel->findSemesterRecords($classroomId, $year, $semester);
                foreach ($allSemesterDocs as $doc) {
                    $ym = $doc['year_month'] ?? '';
                    if ($ym) {
                        $attendanceRecordedMonths[] = $ym;
                        $attendanceSemesterRecords[$ym] = (array)($doc['records'] ?? []);
                    }
                }

                foreach ($termMonthList as $ym) {
                    $parts = explode('-', $ym);
                    $y = (int)$parts[0];
                    $m = (int)$parts[1];
                    $yThai = $y + 543;
                    $hasData = in_array($ym, $attendanceRecordedMonths);
                    $attendanceAvailableMonths[] = [
                        'year_month' => $ym,
                        'name' => ($thaiMonthNames[$m] ?? '') . ' ' . $yThai,
                        'short_name' => ($thaiShortMonths[$m] ?? '') . ' ' . substr((string)$yThai, 2),
                        'month' => $m,
                        'year' => $y,
                        'has_data' => $hasData,
                    ];
                }

                $attendanceSemesterSummary = [
                    'months' => [],
                    'students' => [],
                    'grand_opened_days' => 0,
                ];

                $semesterTotalOpenedDays = 0;
                foreach ($attendanceAvailableMonths as $mInfo) {
                    $ym = $mInfo['year_month'];
                    $y = $mInfo['year'];
                    $m = $mInfo['month'];
                    $dim = (int) date('t', mktime(0, 0, 0, (int)$m, 1, (int)$y));
                    $cHol = $this->customHolidayModel->getHolidays($y, $m);
                    $mHol = ThaiHolidayHelper::getHolidaysForMonth($y, $m, $cHol);
                    
                    $mOpened = 0;
                    $monthDates = [];
                    for ($d = 1; $d <= $dim; $d++) {
                        $ts = mktime(0, 0, 0, $m, $d, $y);
                        $dow = (int)date('w', $ts);
                        $dStr = sprintf('%04d-%02d-%02d', $y, $m, $d);
                        $isWk = ($dow === 0 || $dow === 6);
                        $isH = !empty($mHol[$d]);
                        $isOot = false;
                        if (!empty($termStartDate) && $dStr < $termStartDate) $isOot = true;
                        if (!empty($termEndDate) && $dStr > $termEndDate) $isOot = true;
                        if (!$isWk && !$isH && !$isOot) {
                            $mOpened++;
                        }
                        $monthDates[$d] = [
                            'is_weekend' => $isWk,
                            'is_holiday' => $isH,
                            'is_out_of_term' => $isOot,
                            'date_str' => $dStr
                        ];
                    }
                    $semesterTotalOpenedDays += $mOpened;
                    $attendanceSemesterSummary['months'][$ym] = [
                        'name' => $mInfo['name'],
                        'short_name' => $mInfo['short_name'],
                        'opened_days' => $mOpened,
                        'has_data' => $mInfo['has_data'],
                        'dates' => $monthDates
                    ];
                }
                $attendanceSemesterSummary['grand_opened_days'] = $semesterTotalOpenedDays;

                foreach ($students as $st) {
                    $sid = (string)$st['_id'];
                    $studentTotalAttended = 0;
                    $monthBreakdowns = [];

                    foreach ($attendanceAvailableMonths as $mInfo) {
                        $ym = $mInfo['year_month'];
                        $monthRecs = isset($attendanceSemesterRecords[$ym][$sid]) ? (array)$attendanceSemesterRecords[$ym][$sid] : [];
                        $mPres = 0;
                        $mLate = 0;
                        $mLeave = 0;
                        $mSick = 0;
                        $mAbs = 0;
                        $mAct = 0;
                        foreach ($monthRecs as $d => $v) {
                            $v = trim((string)$v);
                            if ($v === '/') $mPres++;
                            elseif ($v === 'ส') $mLate++;
                            elseif ($v === 'ล') $mLeave++;
                            elseif ($v === 'ป') $mSick++;
                            elseif ($v === 'ข') $mAbs++;
                            elseif ($v === '%') $mAct++;
                        }
                        $mAtt = $mPres + $mLate + $mAct;
                        $studentTotalAttended += $mAtt;
                        $monthBreakdowns[$ym] = [
                            'present' => $mPres,
                            'late' => $mLate,
                            'leave' => $mLeave,
                            'sick' => $mSick,
                            'absent' => $mAbs,
                            'activity' => $mAct,
                            'attended' => $mAtt,
                            'opened' => $attendanceSemesterSummary['months'][$ym]['opened_days'] ?? 0,
                            'daily_records' => $monthRecs
                        ];
                    }

                    $overallPct = $semesterTotalOpenedDays > 0 ? round(($studentTotalAttended / $semesterTotalOpenedDays) * 100, 1) : 0;
                    $isPassed = $overallPct >= 80.0;

                    $attendanceSemesterSummary['students'][$sid] = [
                        'student' => $st,
                        'months' => $monthBreakdowns,
                        'total_attended' => $studentTotalAttended,
                        'total_opened' => $semesterTotalOpenedDays,
                        'overall_percent' => $overallPct,
                        'is_passed' => $isPassed
                    ];
                }
            }

            require BASE_PATH . "/views/pp5/print/{$id}.php";
        } else {
            die('ยังไม่รองรับแบบฟอร์มนี้: ' . htmlspecialchars($id));
        }
    }

    public function excel(): void
    {
        die('Excel export is not implemented yet.');
    }

    public function cover(): void
    {
        die('Cover action is not implemented yet.');
    }
}
