<?php
/**
 * EduSync - View: Dashboard (ผู้ใช้ทั่วไป)
 * (Preline Corporate Theme + Thai + Decorated)
 */
?>
<div class="animate-fade-in">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl sm:text-4xl font-black text-gray-900 tracking-tight flex items-center gap-2.5 py-1">
                สวัสดี, <span class="text-primary"><?= htmlspecialchars($user['first_name']) ?></span> <span class="text-3xl sm:text-4xl animate-bounce-short inline-block origin-bottom-right">👋</span>
            </h1>
            <p class="mt-1 text-sm sm:text-base font-medium text-gray-500 flex items-center">
                ยินดีต้อนรับเข้าสู่แผงควบคุมส่วนตัวของคุณ
            </p>
        </div>
    </div>

    <!-- Stats & Profile Area -->
    <div class="grid lg:grid-cols-3 gap-4 sm:gap-6 mb-8">
        <!-- Main Profile Details -->
        <div class="lg:col-span-2 flex flex-col bg-white border border-gray-100 shadow-sm rounded-2xl relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-primary/10 to-transparent rounded-bl-full -z-10"></div>
            <div class="p-5 md:p-6 border-b border-gray-100 bg-gray-50/50">
                <div class="flex items-center gap-x-3">
                    <div class="w-10 h-10 rounded-xl bg-primary-light text-primary flex items-center justify-center shadow-sm">
                        <i class="fas fa-id-card text-lg"></i>
                    </div>
                    <h2 class="text-lg font-bold text-gray-900">ข้อมูลส่วนตัว (Profile)</h2>
                </div>
            </div>
            <div class="p-5 md:p-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-100 shadow-sm hover:border-primary/30 transition-colors">
                        <p class="text-[11px] font-black text-gray-600 uppercase tracking-wider mb-1.5"><i class="fas fa-at text-gray-500 mr-1"></i> ชื่อผู้ใช้งาน (Username)</p>
                        <p class="text-base font-bold text-gray-900">@<?= htmlspecialchars($user['username']) ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-100 shadow-sm hover:border-primary/30 transition-colors">
                        <p class="text-[11px] font-black text-gray-600 uppercase tracking-wider mb-1.5"><i class="fas fa-envelope text-gray-500 mr-1"></i> อีเมล (Email)</p>
                        <p class="text-base font-bold text-gray-900"><?= htmlspecialchars($user['email']) ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-100 shadow-sm hover:border-primary/30 transition-colors">
                        <p class="text-[11px] font-black text-gray-600 uppercase tracking-wider mb-1.5"><i class="fas fa-user text-gray-500 mr-1"></i> ชื่อ - นามสกุล (Full Name)</p>
                        <p class="text-base font-bold text-gray-900"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-xl border border-gray-100 shadow-sm hover:border-primary/30 transition-colors">
                        <p class="text-[11px] font-black text-gray-600 uppercase tracking-wider mb-1.5"><i class="fas fa-fingerprint text-gray-500 mr-1"></i> รหัสอ้างอิง (System ID)</p>
                        <p class="text-xs font-mono font-bold text-gray-900 tracking-widest uppercase"><?= (string)$user['_id'] ?></p>
                    </div>
                    <div class="p-4 bg-primary-light/30 rounded-xl border border-primary/10 shadow-sm hover:border-primary/30 transition-colors">
                        <p class="text-[11px] font-black text-gray-600 uppercase tracking-wider mb-1.5"><i class="fas fa-shield text-gray-500 mr-1"></i> สิทธิ์การใช้งาน (Role)</p>
                        <p class="text-base font-bold text-primary flex items-center gap-2">
                            <?php if (isset($user['role']) && $user['role'] === 'admin'): ?>
                                <i class="fas fa-shield-halved text-purple-600"></i> ผู้ดูแลระบบ
                            <?php elseif (isset($user['role']) && $user['role'] === 'academic'): ?>
                                <i class="fas fa-graduation-cap text-blue-600"></i> ฝ่ายวิชาการ
                            <?php elseif (isset($user['role']) && $user['role'] === 'personnel'): ?>
                                <i class="fas fa-user-tie text-emerald-600"></i> ฝ่ายบริหารงานบุคคล
                            <?php elseif (isset($user['role']) && $user['role'] === 'general'): ?>
                                <i class="fas fa-building-columns text-amber-600"></i> ฝ่ายบริหารงานทั่วไป
                            <?php else: ?>
                                <i class="fas fa-user-check"></i> ผู้ใช้ทั่วไป
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Status -->
        <div class="flex flex-col bg-white border border-gray-100 shadow-sm rounded-2xl relative overflow-hidden">
            <div class="p-5 md:p-6 border-b border-gray-100 bg-gray-50/50">
                <div class="flex items-center gap-x-3">
                    <div class="w-10 h-10 rounded-xl bg-green-50 text-green-600 flex items-center justify-center shadow-sm">
                        <i class="fas fa-signal text-lg"></i>
                    </div>
                    <h2 class="text-lg font-bold text-gray-900">สถานะระบบ</h2>
                </div>
            </div>
            <div class="p-5 md:p-6 flex-grow flex flex-col justify-center">
                <div class="space-y-5">
                    <div class="flex justify-between items-center pb-4 border-b border-gray-100 border-dashed">
                        <span class="text-sm font-bold text-gray-600">สถานะ (Status)</span>
                        <span class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-bold bg-green-50 text-green-600 border border-green-200 shadow-sm">
                            <span class="w-1.5 h-1.5 inline-block bg-green-500 rounded-full animate-pulse"></span>
                            ออนไลน์
                        </span>
                    </div>
                    <div class="flex justify-between items-center pb-4 border-b border-gray-100 border-dashed">
                        <span class="text-sm font-bold text-gray-600">วันที่ (Date)</span>
                        <span class="text-sm font-bold text-gray-900"><i class="far fa-calendar text-gray-500 mr-1.5"></i> <?= date('d M Y') ?></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm font-bold text-gray-600">เวลา (Time)</span>
                        <span class="text-sm font-bold text-gray-900"><i class="far fa-clock text-gray-500 mr-1.5"></i> <?= date('H:i') ?></span>
                    </div>
                </div>

                <?php
                    $roleCardBg = 'bg-primary-light border-primary/20';
                    $roleIcon = 'fa-info-circle text-primary';
                    $roleTextColor = 'text-primary-dark';
                    if (isset($user['role']) && $user['role'] === 'admin') {
                        $roleCardBg = 'bg-purple-50 border-purple-200';
                        $roleIcon = 'fa-shield-halved text-purple-600';
                        $roleTextColor = 'text-purple-800';
                    } elseif (isset($user['role']) && $user['role'] === 'academic') {
                        $roleCardBg = 'bg-blue-50 border-blue-200';
                        $roleIcon = 'fa-graduation-cap text-blue-600';
                        $roleTextColor = 'text-blue-800';
                    } elseif (isset($user['role']) && $user['role'] === 'personnel') {
                        $roleCardBg = 'bg-emerald-50 border-emerald-200';
                        $roleIcon = 'fa-user-tie text-emerald-600';
                        $roleTextColor = 'text-emerald-800';
                    } elseif (isset($user['role']) && $user['role'] === 'general') {
                        $roleCardBg = 'bg-amber-50 border-amber-200';
                        $roleIcon = 'fa-building-columns text-amber-600';
                        $roleTextColor = 'text-amber-800';
                    }
                ?>
                <div class="mt-6 p-4 <?= $roleCardBg ?> border rounded-xl shadow-sm">
                    <div class="flex items-start gap-x-3">
                        <i class="fas <?= $roleIcon ?> mt-0.5"></i>
                        <p class="text-xs font-semibold <?= $roleTextColor ?> leading-relaxed">
                            <?php if (isset($user['role']) && $user['role'] === 'admin'): ?>
                                คุณกำลังใช้งานระบบในฐานะ <strong>ผู้ดูแลระบบ</strong> คุณมีสิทธิ์เข้าถึงทุกฟังก์ชันรวมถึงการจัดการผู้ใช้งาน
                            <?php elseif (isset($user['role']) && $user['role'] === 'academic'): ?>
                                คุณกำลังใช้งานระบบในฐานะ <strong>ฝ่ายวิชาการ</strong> คุณมีสิทธิ์เข้าถึงฟังก์ชันงานด้านวิชาการและธุรการที่ได้รับมอบหมาย
                            <?php elseif (isset($user['role']) && $user['role'] === 'personnel'): ?>
                                คุณกำลังใช้งานระบบในฐานะ <strong>ฝ่ายบริหารงานบุคคล</strong> คุณมีสิทธิ์เข้าถึงฟังก์ชันงานด้านการบริหารทรัพยากรบุคคลและบุคลากร
                            <?php elseif (isset($user['role']) && $user['role'] === 'general'): ?>
                                คุณกำลังใช้งานระบบในฐานะ <strong>ฝ่ายบริหารงานทั่วไป</strong> คุณมีสิทธิ์เข้าถึงฟังก์ชันงานด้านการบริหารทั่วไปและอาคารสถานที่
                            <?php else: ?>
                                คุณกำลังใช้งานระบบในฐานะผู้ใช้ทั่วไป สิทธิ์การเข้าถึงเมนูและฟังก์ชันบางส่วนอาจถูกจำกัด
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center"><i class="fas fa-bolt text-yellow-500 mr-2"></i> เมนูด่วน (Quick Actions)</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <a href="<?= BASE_URL ?>/dashboard" class="group flex flex-col bg-white border border-gray-100 shadow-sm rounded-2xl hover:shadow-md hover:border-primary/30 transition-all">
            <div class="p-5 flex items-center gap-x-4">
                <div class="flex-shrink-0 flex justify-center items-center h-12 w-12 rounded-xl bg-gray-50 group-hover:bg-primary-light group-hover:text-primary text-gray-500 transition-colors shadow-sm">
                    <i class="fas fa-house text-xl"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 group-hover:text-primary transition-colors">หน้าแรก (Home)</h3>
                    <p class="text-[11px] font-medium text-gray-600 mt-0.5">กลับสู่หน้าแดชบอร์ด</p>
                </div>
            </div>
        </a>

        <a href="<?= BASE_URL ?>/logout" class="group flex flex-col bg-white border border-gray-100 shadow-sm rounded-2xl hover:shadow-md hover:border-red-200 transition-all">
            <div class="p-5 flex items-center gap-x-4">
                <div class="flex-shrink-0 flex justify-center items-center h-12 w-12 rounded-xl bg-gray-50 group-hover:bg-red-50 group-hover:text-red-500 text-gray-500 transition-colors shadow-sm">
                    <i class="fas fa-right-from-bracket text-xl"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900 group-hover:text-red-500 transition-colors">ออกจากระบบ</h3>
                    <p class="text-[11px] font-medium text-gray-600 mt-0.5">สิ้นสุดเซสชันปัจจุบัน</p>
                </div>
            </div>
        </a>
    </div>

</div>
