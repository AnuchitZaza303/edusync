<?php
/**
 * EduSync - View: ปพ.5 (สมุดบันทึกผลการพัฒนาคุณภาพผู้เรียน)
 * 
 * ไฟล์หลักที่ทำหน้าที่ประสานงาน (Coordinator) รวม partial ย่อยต่างๆ:
 *   1. _header.php        - ส่วนหัว + Tab Switcher
 *   2. _filter.php        - แถบกรองห้องเรียน/ปี/ภาคเรียน
 *   3. _cover.php         - หน้าปก ปพ.5 (Tab 1)
 *   4. _stats_cards.php   - การ์ดสถิติ + Toolbar (Tab 2&3)
 *   5. _assessment_table.php - ตารางประเมิน (Tab 3&4)
 *   6. _attendance.php    - บันทึกเวลาเรียน (Tab 2)
 *   7. _scripts.php       - JavaScript ทั้งหมด
 * 
 * อิงตามหลักสูตรแกนกลางการศึกษาขั้นพื้นฐาน 2551 (ฉบับปรับปรุง 2560)
 * สำหรับครูประจำชั้นที่ได้รับมอบหมายดูแลห้องเรียน และผู้ดูแลระบบ
 */

// ─── ตัวแปรส่วนกลาง ─────────────────────────────────────────
$user = \App\Middleware\Auth::user();
$totalStudents = count($students);
$activeTab = $activeTab ?? 'cover';
$isCover = ($activeTab === 'cover');
$isAttendance = ($activeTab === 'attendance');
$isScores = ($activeTab === 'scores');
$isReading = ($activeTab === 'reading');
$isCharacteristic = ($activeTab === 'characteristic');
$isReport = ($activeTab === 'report' || $activeTab === 'print' || $activeTab === 'reports');

$activeSummary = $isReading ? ($readingSummary ?? []) : ($summary ?? []);
$assessedCount = $activeSummary['total_assessed'] ?? 0;
?>

<!-- ─── Main Container ───────────────────────────────────────── -->
<div class="w-full animate-fade-in space-y-6 pb-12">

    <?php // ─── 1. Header + Tab Switcher ─── ?>
    <?php require __DIR__ . '/partials/_header.php'; ?>

    <?php // ─── 2. Filter Bar (ห้อง / ปี / เทอม) ─── ?>
    <?php require __DIR__ . '/partials/_filter.php'; ?>

    <?php // ─── 3. Tab Content ─── ?>
    <?php if ($isCover): ?>

        <?php // ── Tab 1: หน้าปก ปพ.5 ── ?>
        <?php require __DIR__ . '/partials/_cover.php'; ?>

    <?php elseif ($isAttendance): ?>

        <?php // ── Tab 2: บันทึกเวลาเรียน (ดึงจากธุรการชั้นเรียน) ── ?>
        <?php require __DIR__ . '/partials/_attendance.php'; ?>

    <?php elseif ($isScores): ?>

        <?php // ── Tab 3: บันทึกคะแนนรายวิชา (สัดส่วน 70:30) ── ?>
        <?php require __DIR__ . '/partials/_subject_scores.php'; ?>

    <?php elseif ($isReport): ?>

        <?php // ── Tab 6: พิมพ์รายงาน ปพ.5 ── ?>
        <?php require __DIR__ . '/partials/_reports.php'; ?>

    <?php else: ?>

        <?php // ── Tab 4&5: การ์ดสถิติ + Toolbar ── ?>
        <?php require __DIR__ . '/partials/_stats_cards.php'; ?>

        <?php // ── Tab 4&5: ตารางประเมิน ── ?>
        <?php require __DIR__ . '/partials/_assessment_table.php'; ?>

    <?php endif; ?>

</div>

<?php // ─── 4. JavaScript ─── ?>
<?php require __DIR__ . '/partials/_scripts.php'; ?>
