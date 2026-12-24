<?php
/**
 * EduSync - View: งานธุรการชั้นเรียน (Classroom Administration)
 * 
 * หน้าหลักรวมระบบงานธุรการชั้นเรียนทั้ง 8 ระบบ:
 *   1. daily_record  - บันทึกกิจกรรมประจำวัน (รวม)
 *   2. attendance    - เช็คชื่อเข้าเรียน
 *   3. milk          - บันทึกการดื่มนม
 *   4. lunch         - บันทึกอาหารกลางวัน
 *   5. toothbrush    - บันทึกการแปรงฟัน
 *   6. growth        - บันทึกน้ำหนักและส่วนสูง
 *   7. savings       - บันทึกการออมเงิน
 *   8. report        - รายงาน PDF
 */

$user = \App\Middleware\Auth::user();
$isAdmin = ($user['role'] ?? '') === 'admin';
$activeTab = $activeTab ?? ($_GET['tab'] ?? 'daily_record');
$validTabs = ['daily_record', 'attendance', 'milk', 'lunch', 'toothbrush', 'growth', 'savings', 'report'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'daily_record';
}
?>

<div class="w-full animate-fade-in space-y-6 pb-12">
    <!-- 1. Header + Tab Switcher -->
    <?php require __DIR__ . '/partials/_header.php'; ?>

    <!-- 2. Active Tab Content -->
    <div class="tab-content-wrapper">
        <?php
        switch ($activeTab) {
            case 'attendance':
                require __DIR__ . '/partials/_attendance.php';
                break;
            case 'milk':
                require __DIR__ . '/partials/_milk.php';
                break;
            case 'lunch':
                require __DIR__ . '/partials/_lunch.php';
                break;
            case 'toothbrush':
                require __DIR__ . '/partials/_toothbrush.php';
                break;
            case 'growth':
                require __DIR__ . '/partials/_growth.php';
                break;
            case 'savings':
                require __DIR__ . '/partials/_savings.php';
                break;
            case 'report':
                require __DIR__ . '/partials/_report.php';
                break;
            case 'daily_record':
            default:
                require __DIR__ . '/partials/_daily_record.php';
                break;
        }
        ?>
    </div>
</div>
