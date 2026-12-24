<?php
/**
 * EduSync - Main Layout (Preline Style + Thai + Decorated)
 */
?>
<?php
$sysSettings = \App\Models\SystemSetting::getAll();
$appName = htmlspecialchars($sysSettings['app_name'] ?? 'EduSync');
$appNameTh = htmlspecialchars($sysSettings['app_name_th'] ?? 'ระบบบริหารสถานศึกษา');
$appDesc = htmlspecialchars($sysSettings['app_description'] ?? 'ระบบบริหารจัดการสถานศึกษา');
$appLogo = $sysSettings['app_logo'] ?? '';
$footerText = htmlspecialchars($sysSettings['footer_text'] ?? '© ' . date('Y') . ' EduSync. All rights reserved.');
$siteVersion = trim((string)($sysSettings['site_version'] ?? ''));
$csrfTokenMeta = \App\Helpers\ClassroomAdminTermHelper::getCsrfToken();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= $appDesc ?>">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfTokenMeta) ?>">
    <meta name="base-url" content="<?= htmlspecialchars(BASE_URL) ?>">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' . $appName : $appName ?></title>

    <!-- Google Fonts: Inter & Sarabun -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- TailwindCSS v3 CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'Sarabun', 'sans-serif'],
                        sarabun: ['Sarabun', 'sans-serif'],
                    },
                    colors: {
                        primary: '#2563eb',       /* blue-600 */
                        'primary-dark': '#1d4ed8',  /* blue-700 */
                        'primary-light': '#eff6ff', /* blue-50 */
                        accent: '#3b82f6',        /* blue-500 */
                        'accent-light': '#dbeafe',  /* blue-100 */
                        danger: '#ef4444',
                        success: '#22c55e',
                        warning: '#f59e0b',
                    }
                }
            }
        }
    </script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= time() ?>">
</head>
<body class="font-sans bg-[#f0f4f8] text-gray-900 antialiased selection:bg-primary selection:text-white relative z-0 overflow-x-hidden">

    <!-- Ambient Background Decorations for entire app -->
    <div class="fixed top-[-10%] left-[-10%] w-[40%] h-[40%] rounded-full bg-primary/10 blur-3xl -z-10 pointer-events-none"></div>
    <div class="fixed bottom-[-10%] right-[-10%] w-[40%] h-[40%] rounded-full bg-accent/10 blur-3xl -z-10 pointer-events-none"></div>

    <?php if (!isset($hideSidebar) || !$hideSidebar): ?>
        <!-- ========== HEADER ========== -->
        <header class="sticky top-0 inset-x-0 flex flex-wrap sm:justify-start sm:flex-nowrap z-[48] w-full bg-white border-b border-gray-200 text-sm py-2.5 sm:py-3.5 lg:pl-64 shadow-sm transition-all">
            <nav class="flex basis-full items-center w-full mx-auto px-4 sm:px-6" aria-label="Global">
                <div class="mr-5 lg:mr-0 lg:hidden flex items-center">
                    <a class="flex-none text-xl font-bold bg-gradient-to-r from-primary to-accent bg-clip-text text-transparent flex items-center gap-2" href="<?= BASE_URL ?>/" aria-label="<?= $appName ?>">
                        <?php if ($appLogo): ?>
                            <img src="<?= BASE_URL . $appLogo ?>" alt="Logo" class="w-8 h-8 object-contain">
                        <?php else: ?>
                            <i class="fas fa-graduation-cap mr-1 text-primary"></i>
                        <?php endif; ?>
                        <?= $appName ?>
                    </a>
                </div>

                <div class="w-full flex items-center justify-end ml-auto sm:justify-between sm:gap-x-3 sm:order-3">
                    <div class="sm:hidden">
                        <button type="button" class="w-[2.375rem] h-[2.375rem] inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-full border border-transparent text-gray-700 hover:bg-gray-100 disabled:opacity-50 disabled:pointer-events-none">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>

                    <div class="hidden sm:block">
                        <ol class="flex items-center whitespace-nowrap min-w-0" aria-label="Breadcrumb">
                            <li class="text-sm">
                                <a class="flex items-center text-gray-500 hover:text-primary transition-colors font-medium text-[15px]" href="<?= BASE_URL ?>/dashboard">
                                    หน้าหลัก
                                    <i class="fas fa-chevron-right text-gray-400 mx-3 text-[11px]"></i>
                                </a>
                            </li>
                            <li class="text-sm font-bold text-gray-800 truncate text-[15px]" aria-current="page">
                                <?= isset($pageTitle) ? htmlspecialchars(str_replace([' - EduSync', ' - ' . $appName], '', $pageTitle)) : 'แดชบอร์ด' ?>
                            </li>
                        </ol>
                    </div>

                    <div class="flex flex-row items-center justify-end gap-3">
                        <button type="button" class="relative w-[2.375rem] h-[2.375rem] inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-full border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:text-primary shadow-sm transition-all">
                            <i class="far fa-bell text-lg"></i>
                            <span class="absolute top-0 right-0 inline-flex items-center justify-center w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white"></span>
                        </button>

                        <?php $currentUser = \App\Middleware\Auth::user(); ?>
                        <div class="relative inline-flex items-center gap-x-2 pl-2 border-l border-gray-200 ml-1">
                            <?php if (\App\Middleware\Auth::isLoggedIn()): ?>
                            <div class="w-9 h-9 bg-gradient-to-br from-primary to-accent rounded-full flex items-center justify-center text-white font-bold shadow-md shadow-primary/30 transform hover:scale-105 transition-transform cursor-pointer">
                                <?= mb_strtoupper(mb_substr($currentUser['first_name'], 0, 1, 'UTF-8'), 'UTF-8') ?>
                            </div>
                            <div class="hidden sm:flex flex-col">
                                <span class="text-sm font-bold text-gray-900 leading-none"><?= htmlspecialchars($currentUser['first_name']) ?></span>
                                <span class="text-[10px] font-bold text-gray-600 mt-1"><?= \App\Models\User::getRoleLabel($currentUser['role'] ?? '') ?></span>
                            </div>
                            <?php else: ?>
                            <div class="w-9 h-9 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 font-bold shadow-sm">
                                <i class="fas fa-user text-sm"></i>
                            </div>
                            <div class="hidden sm:flex flex-col">
                                <span class="text-sm font-bold text-gray-900 leading-none">ผู้เยี่ยมชม</span>
                                <span class="text-[10px] font-bold text-gray-600 mt-1">บุคคลทั่วไป</span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </nav>
        </header>
        <!-- ========== END HEADER ========== -->

        <!-- ========== MAIN SIDEBAR ========== -->
        <div id="application-sidebar" class="hs-overlay [--auto-close:lg] hs-overlay-open:translate-x-0 -translate-x-full transition-all duration-300 transform hidden fixed top-0 start-0 bottom-0 z-[60] w-64 bg-white border-e border-gray-200 pt-7 flex flex-col lg:block lg:translate-x-0 lg:end-auto lg:bottom-0 shadow-lg shadow-gray-200/50">
            <div class="px-6 flex items-center justify-center pb-6 mt-1 border-b border-gray-100">
                <a class="flex items-center gap-3" href="<?= BASE_URL ?>/" aria-label="<?= $appName ?>">
                    <?php if ($appLogo): ?>
                        <div class="w-11 h-11 bg-white rounded-xl flex items-center justify-center shadow-sm shrink-0 border border-gray-100 overflow-hidden">
                            <img src="<?= BASE_URL . $appLogo ?>" alt="Logo" class="max-w-full max-h-full object-contain">
                        </div>
                    <?php else: ?>
                        <div class="w-11 h-11 bg-primary-light rounded-xl flex items-center justify-center shadow-sm shrink-0">
                            <i class="fas fa-graduation-cap text-2xl text-primary"></i>
                        </div>
                    <?php endif; ?>
                    <div class="flex flex-col">
                        <span class="text-2xl font-black bg-gradient-to-r from-primary to-accent bg-clip-text text-transparent leading-none"><?= $appName ?></span>
                        <span class="text-[10px] font-bold text-gray-500 mt-1"><?= $appNameTh ?></span>
                    </div>
                </a>
            </div>

            <nav class="hs-accordion-group p-4 w-full h-full overflow-y-auto pb-40" data-hs-accordion-always-open>
                <ul class="space-y-2">
                    
                    <?php 
                        $currentUri = $_SERVER['REQUEST_URI'] ?? '';
                        // ตรวจสอบว่าเป็นหน้าแรกสุดหรือไม่ (ไม่รวม Query String)
                        $parsedUri = parse_url($currentUri, PHP_URL_PATH);
                        $isHome = rtrim($parsedUri, '/') === rtrim(BASE_URL, '/');

                        $isPersonnelPage = strpos($currentUri, '/admin') !== false;
                        $isAcademicYear = strpos($currentUri, '/academic-year') !== false;
                        $isSubject = strpos($currentUri, '/subject') !== false || strpos($currentUri, '/course-structure') !== false;
                        $isClub = strpos($currentUri, '/club') !== false || strpos($currentUri, '/activity') !== false;
                        $isCharacteristic = strpos($currentUri, '/characteristic') !== false || strpos($currentUri, '/indicators') !== false;
                        $isReadingAnalysis = strpos($currentUri, '/reading-analysis') !== false || strpos($currentUri, '/reading-indicator') !== false;
                        $isStudent = strpos($currentUri, '/student') !== false;
                        $isClassroom = strpos($currentUri, '/classroom') !== false;
                        $isSettings = strpos($currentUri, '/settings') !== false;
                        $isCurriculumIndicator = strpos($currentUri, '/curriculum-indicator') !== false || strpos($currentUri, '/subject-indicator') !== false;
                        $isPp5 = strpos($currentUri, '/pp5') !== false || strpos($currentUri, '/pp-5') !== false || strpos($currentUri, '/pp_5') !== false;
                        // PP5 sub-tab detection
                        $pp5Tab = $_GET['tab'] ?? 'cover';
                        $isPp5Cover = $isPp5 && $pp5Tab === 'cover';
                        $isPp5Attendance = $isPp5 && $pp5Tab === 'attendance';
                        $isPp5Scores = $isPp5 && ($pp5Tab === 'scores' || $pp5Tab === 'score');
                        $isPp5Characteristic = $isPp5 && $pp5Tab === 'characteristic';
                        $isPp5Reading = $isPp5 && $pp5Tab === 'reading';
                        $isPp5Report = $isPp5 && ($pp5Tab === 'report' || $pp5Tab === 'print' || $pp5Tab === 'reports');
                        
                        $isAcademicActive = $isAcademicYear || $isSubject || $isCurriculumIndicator || $isClub || $isCharacteristic || $isReadingAnalysis || $isStudent || $isClassroom || $isPersonnelPage;
                    ?>
                    
                    <!-- เมนูหลัก: หน้าแรก (แดชบอร์ดหลัก) -->
                    <li>
                        <a class="flex items-center gap-x-3.5 py-2 px-3 text-sm font-bold <?= $isHome ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center transition-all <?= $isHome ? 'bg-primary text-white shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                <i class="fas fa-home"></i>
                            </div>
                            หน้าหลัก
                        </a>
                    </li>

                    <!-- เมนู: ฝ่ายวิชาการ (เฉพาะ Admin และ ฝ่ายวิชาการ เท่านั้น) -->
                    <?php if (\App\Middleware\Auth::isAcademicOrAdmin()): ?>
                    <li class="hs-accordion <?= $isAcademicActive ? 'active' : '' ?>" id="academic-accordion">
                        <button type="button" class="hs-accordion-toggle flex items-center gap-x-3.5 py-2 px-3 w-full text-sm font-bold <?= $isAcademicActive ? 'text-primary' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center transition-all <?= $isAcademicActive ? 'bg-primary/10 text-primary shadow-sm' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary' ?>">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            ฝ่ายวิชาการ
                            <i class="fas fa-chevron-up hs-accordion-active:block ms-auto hidden text-xs text-gray-400"></i>
                            <i class="fas fa-chevron-down hs-accordion-active:hidden ms-auto block text-xs text-gray-400"></i>
                        </button>
                        
                        <div id="academic-accordion-child" class="hs-accordion-content w-full overflow-hidden transition-[height] duration-300 <?= $isAcademicActive ? '' : 'hidden' ?>">
                            <ul class="pt-2 ps-6 space-y-1">
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-sm font-bold <?= $isAcademicYear ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-1" href="<?= BASE_URL ?>/academic-year">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isAcademicYear ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-calendar-alt text-xs"></i>
                                        </div>
                                        จัดการปีการศึกษา
                                    </a>
                                </li>
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-sm font-bold <?= $isPersonnelPage ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-1" href="<?= BASE_URL ?>/admin/users">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isPersonnelPage ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-users text-xs"></i>
                                        </div>
                                        จัดการผู้ใช้งาน
                                    </a>
                                </li>
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-sm font-bold <?= $isStudent ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-1" href="<?= BASE_URL ?>/student">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isStudent ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-user-graduate text-xs"></i>
                                        </div>
                                        จัดการนักเรียน
                                    </a>
                                </li>
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-sm font-bold <?= $isClassroom ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-1" href="<?= BASE_URL ?>/classroom">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isClassroom ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-chalkboard-teacher text-xs"></i>
                                        </div>
                                        จัดการชั้นเรียน
                                    </a>
                                </li>
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-sm font-bold <?= $isSubject ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-1" href="<?= BASE_URL ?>/subject">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isSubject ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-book-bookmark text-xs"></i>
                                        </div>
                                        โครงสร้างรายวิชา
                                    </a>
                                </li>
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-sm font-bold <?= $isCurriculumIndicator ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-1" href="<?= BASE_URL ?>/curriculum-indicator">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isCurriculumIndicator ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-list-check text-xs"></i>
                                        </div>
                                        ตัวชี้วัดรายวิชา
                                    </a>
                                </li>
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-sm font-bold <?= $isClub ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-1" href="<?= BASE_URL ?>/club">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isClub ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-users-rectangle text-xs"></i>
                                        </div>
                                        กิจกรรมชุมนุม/ชมรม
                                    </a>
                                </li>
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-sm font-bold <?= $isCharacteristic ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-1" href="<?= BASE_URL ?>/characteristic">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isCharacteristic ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-award text-xs"></i>
                                        </div>
                                        ตัวชี้วัดคุณลักษณะอันพึงประสงค์
                                    </a>
                                </li>
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-sm font-bold <?= $isReadingAnalysis ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-1" href="<?= BASE_URL ?>/reading-analysis">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isReadingAnalysis ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-book-reader text-xs"></i>
                                        </div>
                                        ตัวชี้วัดการอ่าน คิดวิเคราะห์ และเขียน
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <?php endif; ?>

                    <!-- เมนู: ฝ่ายบริหารงานบุคคล (เฉพาะ Admin และ ฝ่ายบริหารงานบุคคล เท่านั้น) -->
                    <?php if (\App\Middleware\Auth::isPersonnelOrAdmin()): ?>
                    <li class="hs-accordion <?= $isPersonnelPage ? 'active' : '' ?>" id="personnel-accordion">
                        <button type="button" class="hs-accordion-toggle flex items-center gap-x-3.5 py-2 px-3 w-full text-sm font-bold <?= $isPersonnelPage ? 'text-primary' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center transition-all <?= $isPersonnelPage ? 'bg-primary/10 text-primary shadow-sm' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary' ?>">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            ฝ่ายบริหารงานบุคคล
                            <i class="fas fa-chevron-up hs-accordion-active:block ms-auto hidden text-xs text-gray-400"></i>
                            <i class="fas fa-chevron-down hs-accordion-active:hidden ms-auto block text-xs text-gray-400"></i>
                        </button>
                        
                        <div id="personnel-accordion-child" class="hs-accordion-content w-full overflow-hidden transition-[height] duration-300 <?= $isPersonnelPage ? '' : 'hidden' ?>">
                            <ul class="pt-2 ps-6 space-y-1">
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-sm font-bold <?= $isPersonnelPage ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-1" href="<?= BASE_URL ?>/admin">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isPersonnelPage ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-users text-xs"></i>
                                        </div>
                                        ข้อมูลบุคลากร
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <?php endif; ?>

                    <?php if (\App\Middleware\Auth::isLoggedIn()): ?>
                    <?php
                        $isClassAdmin = strpos($currentUri, '/classroom_admin') !== false || strpos($currentUri, '/classroom-admin') !== false || strpos($currentUri, '/class-admin') !== false;
                        $classAdminTab = $_GET['tab'] ?? '';

                        $isDailyRecord = ($isClassAdmin && ($classAdminTab === 'daily_record' || $classAdminTab === '')) || strpos($currentUri, '/daily_record') !== false;
                        $isAttendance = ($isClassAdmin && $classAdminTab === 'attendance') || strpos($currentUri, '/attendance') !== false;
                        $isMilk = ($isClassAdmin && $classAdminTab === 'milk') || strpos($currentUri, '/milk') !== false;
                        $isLunch = ($isClassAdmin && $classAdminTab === 'lunch') || strpos($currentUri, '/lunch') !== false;
                        $isToothbrush = ($isClassAdmin && $classAdminTab === 'toothbrush') || strpos($currentUri, '/toothbrush') !== false;
                        $isGrowth = ($isClassAdmin && $classAdminTab === 'growth') || strpos($currentUri, '/growth') !== false;
                        $isSavings = ($isClassAdmin && $classAdminTab === 'savings') || strpos($currentUri, '/savings') !== false;
                        $isReport = ($isClassAdmin && $classAdminTab === 'report') || strpos($currentUri, '/report') !== false;

                        $isClassAdminActive = $isClassAdmin || $isDailyRecord || $isAttendance || $isMilk || $isLunch || $isToothbrush || $isGrowth || $isReport || $isSavings;
                    ?>
                    <li class="hs-accordion <?= $isClassAdminActive ? 'active' : '' ?>" id="class-admin-accordion">
                        <button type="button" class="hs-accordion-toggle flex items-center gap-x-3.5 py-2 px-3 w-full text-sm font-bold <?= $isClassAdminActive ? 'text-primary' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-2">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center transition-all <?= $isClassAdminActive ? 'bg-primary/10 text-primary shadow-sm' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary' ?>">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                            ธุรการชั้นเรียน
                            <i class="fas fa-chevron-up hs-accordion-active:block ms-auto hidden text-xs text-gray-400"></i>
                            <i class="fas fa-chevron-down hs-accordion-active:hidden ms-auto block text-xs text-gray-400"></i>
                        </button>
                        
                        <div id="class-admin-accordion-child" class="hs-accordion-content w-full overflow-hidden transition-[height] duration-300 <?= $isClassAdminActive ? '' : 'hidden' ?>">
                            <ul class="pt-2 ps-6 space-y-1">
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isDailyRecord ? 'bg-primary text-white shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/classroom_admin?tab=daily_record">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isDailyRecord ? 'bg-white/20 text-white' : 'bg-primary/10 text-primary group-hover:bg-primary/20 group-hover:scale-105' ?>">
                                            <i class="fas fa-tasks text-[10px]"></i>
                                        </div>
                                        บันทึกกิจกรรมรวม (รายวัน)
                                    </a>
                                </li>
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isAttendance ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/classroom_admin?tab=attendance">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isAttendance ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-user-check text-[10px]"></i>
                                        </div>
                                        เช็คชื่อเข้าเรียน
                                    </a>
                                </li>
                                <li class="mt-1">
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isMilk ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/classroom_admin?tab=milk">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isMilk ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-glass-water text-[10px]"></i>
                                        </div>
                                        บันทึกการดื่มนม
                                    </a>
                                </li>
                                <li class="mt-1">
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isLunch ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/classroom_admin?tab=lunch">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isLunch ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-utensils text-[10px]"></i>
                                        </div>
                                        บันทึกอาหารกลางวัน
                                    </a>
                                </li>
                                <li class="mt-1">
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isToothbrush ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/classroom_admin?tab=toothbrush">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isToothbrush ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-tooth text-[10px]"></i>
                                        </div>
                                        บันทึกการแปรงฟัน
                                    </a>
                                </li>
                                <li class="mt-1">
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isGrowth ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/classroom_admin?tab=growth">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isGrowth ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-weight-scale text-[10px]"></i>
                                        </div>
                                        บันทึกน้ำหนักส่วนสูง
                                    </a>
                                </li>
                                <li class="mt-1">
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isSavings ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/classroom_admin?tab=savings">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isSavings ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-piggy-bank text-[10px]"></i>
                                        </div>
                                        บันทึกการออมเงิน
                                    </a>
                                </li>
                                <li class="mt-1">
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isReport ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/classroom_admin?tab=report">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isReport ? 'bg-white text-primary shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                            <i class="fas fa-file-pdf text-[10px]"></i>
                                        </div>
                                        รายงาน PDF
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <?php endif; // \App\Middleware\Auth::isLoggedIn() ?>

                    <!-- เมนูใหม่: ปพ.5 (เฉพาะครูประจำชั้นที่ได้รับมอบหมาย และ Admin เท่านั้น) -->
                    <?php if (\App\Middleware\Auth::isHomeroomTeacherOrAdmin()): ?>
                    <li class="hs-accordion <?= $isPp5 ? 'active' : '' ?>" id="pp5-accordion">
                        <button type="button" class="hs-accordion-toggle flex items-center gap-x-3.5 py-2.5 px-3 w-full text-sm font-bold <?= $isPp5 ? 'text-primary' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-2">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center transition-all <?= $isPp5 ? 'bg-primary/10 text-primary shadow-sm' : 'bg-emerald-50 text-emerald-600 group-hover:bg-primary/20 group-hover:text-primary' ?>">
                                <i class="fas fa-file-shield"></i>
                            </div>
                            <span class="tracking-tight">ปพ.5</span>
                            <span class="ms-auto me-2 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold <?= $isPp5 ? 'bg-primary/10 text-primary' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>">
                                ครูประจำชั้น
                            </span>
                            <i class="fas fa-chevron-up hs-accordion-active:block ms-auto hidden text-xs text-gray-400"></i>
                            <i class="fas fa-chevron-down hs-accordion-active:hidden ms-auto block text-xs text-gray-400"></i>
                        </button>

                        <div id="pp5-accordion-child" class="hs-accordion-content w-full overflow-hidden transition-[height] duration-300 <?= $isPp5 ? '' : 'hidden' ?>">
                            <ul class="pt-2 ps-6 space-y-1">
                                <li>
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isPp5Cover ? 'bg-primary text-white shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/pp5?tab=cover">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isPp5Cover ? 'bg-white/20 text-white' : 'bg-emerald-50 text-emerald-600 group-hover:bg-primary/20 group-hover:scale-105' ?>">
                                            <i class="fas fa-id-card text-[10px]"></i>
                                        </div>
                                        หน้าปก
                                    </a>
                                </li>
                                <li class="mt-1">
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isPp5Attendance ? 'bg-primary text-white shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/pp5?tab=attendance">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isPp5Attendance ? 'bg-white/20 text-white' : 'bg-emerald-50 text-emerald-600 group-hover:bg-primary/20 group-hover:scale-105' ?>">
                                            <i class="fas fa-clipboard-user text-[10px]"></i>
                                        </div>
                                        บันทึกเวลาเรียน
                                    </a>
                                </li>
                                <li class="mt-1">
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isPp5Scores ? 'bg-primary text-white shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/pp5?tab=scores">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isPp5Scores ? 'bg-white/20 text-white' : 'bg-purple-50 text-purple-600 group-hover:bg-primary/20 group-hover:scale-105' ?>">
                                            <i class="fas fa-file-pen text-[10px]"></i>
                                        </div>
                                        บันทึกคะแนนรายวิชา
                                    </a>
                                </li>
                                <li class="mt-1">
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isPp5Characteristic ? 'bg-primary text-white shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/pp5?tab=characteristic">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isPp5Characteristic ? 'bg-white/20 text-white' : 'bg-emerald-50 text-emerald-600 group-hover:bg-primary/20 group-hover:scale-105' ?>">
                                            <i class="fas fa-award text-[10px]"></i>
                                        </div>
                                        คุณลักษณะอันพึงประสงค์
                                    </a>
                                </li>
                                <li class="mt-1">
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isPp5Reading ? 'bg-primary text-white shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/pp5?tab=reading">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isPp5Reading ? 'bg-white/20 text-white' : 'bg-emerald-50 text-emerald-600 group-hover:bg-primary/20 group-hover:scale-105' ?>">
                                            <i class="fas fa-book-reader text-[10px]"></i>
                                        </div>
                                        การอ่าน คิดวิเคราะห์ เขียน
                                    </a>
                                </li>
                                <li class="mt-1">
                                    <a class="flex items-center gap-x-3 py-2 px-3 text-xs font-bold <?= $isPp5Report ? 'bg-primary text-white shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group" href="<?= BASE_URL ?>/pp5?tab=report">
                                        <div class="w-6 h-6 rounded-md flex items-center justify-center transition-all <?= $isPp5Report ? 'bg-white/20 text-white' : 'bg-emerald-50 text-emerald-600 group-hover:bg-primary/20 group-hover:scale-105' ?>">
                                            <i class="fas fa-print text-[10px]"></i>
                                        </div>
                                        พิมพ์รายงาน
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>

            <div class="absolute bottom-0 left-0 w-full p-4 border-t border-gray-100 bg-white">
                <ul class="space-y-2">
                    <?php if (\App\Middleware\Auth::isAdmin()): ?>
                    <li>
                        <a class="flex items-center gap-x-3.5 py-2 px-3 text-sm font-bold <?= $isSettings ? 'bg-primary/10 text-primary shadow-sm' : 'text-gray-700 hover:text-primary hover:bg-gray-50' ?> rounded-xl transition-all group mt-1" href="<?= BASE_URL ?>/settings">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center transition-all <?= $isSettings ? 'bg-primary text-white shadow-sm scale-105' : 'bg-gray-100 text-gray-500 group-hover:bg-primary/20 group-hover:text-primary group-hover:scale-105' ?>">
                                <i class="fas fa-cog"></i>
                            </div>
                            ตั้งค่าระบบ
                        </a>
                    </li>
                    <?php endif; ?>

                    <?php if (\App\Middleware\Auth::isLoggedIn()): ?>
                    <li>
                        <a class="flex items-center gap-x-3.5 py-2 px-3 text-sm font-bold text-red-500 hover:bg-red-50 hover:text-red-600 rounded-xl mt-1 transition-all group" href="<?= BASE_URL ?>/logout">
                            <div class="w-8 h-8 rounded-lg bg-red-100 text-red-500 flex items-center justify-center transition-all group-hover:bg-red-500 group-hover:text-white group-hover:scale-105 shadow-sm">
                                <i class="fas fa-right-from-bracket"></i>
                            </div>
                            ออกจากระบบ
                        </a>
                    </li>
                    <?php else: ?>
                    <li>
                        <a class="flex items-center gap-x-3.5 py-2 px-3 text-sm font-bold text-primary hover:bg-primary/10 hover:text-primary rounded-xl mt-1 transition-all group" href="<?= BASE_URL ?>/login">
                            <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center transition-all group-hover:bg-primary group-hover:text-white group-hover:scale-105 shadow-sm">
                                <i class="fas fa-sign-in-alt"></i>
                            </div>
                            เข้าสู่ระบบ
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <!-- ========== END MAIN SIDEBAR ========== -->

        <!-- Content -->
        <div class="w-full lg:ps-64 flex flex-col min-h-[calc(100vh-64px)]">
            <div class="p-4 sm:p-6 lg:p-8 space-y-4 sm:space-y-6 flex-1">
                <?php require $content; ?>
            </div>
            
            <!-- ========== FOOTER ========== -->
            <footer class="mt-auto py-5 px-4 sm:px-6 lg:px-8 bg-white border-t border-gray-200">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <p class="text-sm text-gray-500">
                            <?= $footerText ?>
                        </p>
                        <?php if ($siteVersion !== ''): ?>
                            <?php $verLabel = (stripos($siteVersion, 'v') === 0) ? $siteVersion : ('v' . $siteVersion); ?>
                            <span id="footerVersionBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-gray-100 text-gray-600 border border-gray-200"><?= htmlspecialchars($verLabel) ?></span>
                        <?php else: ?>
                            <span id="footerVersionBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold bg-gray-100 text-gray-600 border border-gray-200">v1.0</span>
                        <?php endif; ?>
                        <?php if (\App\Middleware\Auth::isAdmin()): ?>
                            <button type="button" id="footerUpdatePill" class="hidden inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition-colors cursor-pointer"></button>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center gap-4 text-sm text-gray-500">
                        <a href="#" class="hover:text-primary transition-colors">นโยบายความเป็นส่วนตัว</a>
                        <span class="text-gray-300">|</span>
                        <a href="#" class="hover:text-primary transition-colors">ข้อกำหนดการใช้งาน</a>
                    </div>
                </div>
            </footer>
            <!-- ========== END FOOTER ========== -->
        </div>

    <?php else: ?>
        <!-- Not logged in layout (centered) -->
        <main class="flex-1 relative z-10">
            <?php require $content; ?>
        </main>
    <?php endif; ?>
    <!-- Preline JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/preline@2.1.0/dist/preline.min.js"></script>

    <!-- Custom JS -->
    <script src="<?= BASE_URL ?>/assets/js/app.js?v=<?= time() ?>"></script>
    <?php if (\App\Middleware\Auth::isAdmin()): ?>
    <script src="<?= BASE_URL ?>/assets/js/admin_update_notifier.js?v=<?= @filemtime(BASE_PATH . '/assets/js/admin_update_notifier.js') ?: time() ?>"></script>
    <?php endif; ?>
</body>
</html>
