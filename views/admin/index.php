<?php
/**
 * EduSync - View: Admin Panel
 * หน้าจัดการผู้ใช้สำหรับ Admin (Preline Corporate Theme + Thai + Decorated)
 */
?>
<div class="animate-fade-in">

    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-black text-gray-800 tracking-tight">ข้อมูลบุคลากร</h1>
            <p class="mt-1.5 text-sm font-medium text-gray-500">จัดการข้อมูลบุคลากรและกำหนดสิทธิ์ในระบบได้อย่างรวดเร็ว</p>
        </div>
        <div>
            <a class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-primary text-white hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-all shadow-md shadow-primary/30" href="#">
                <i class="fas fa-plus"></i> เพิ่มผู้ใช้งาน
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4 mb-8">
        <!-- Total Users -->
        <div class="flex flex-col bg-white border border-gray-100 shadow-sm rounded-2xl relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="absolute right-0 top-0 w-20 h-20 bg-gradient-to-br from-primary/10 to-accent/5 rounded-bl-[80px] -z-10 group-hover:scale-110 transition-transform"></div>
            <div class="p-4 sm:p-5">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-[10px] uppercase tracking-wider font-black text-gray-500 mb-1">ผู้ใช้ทั้งหมด</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-gray-900">
                            <?= $totalUsers ?>
                        </h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-primary-light text-primary flex items-center justify-center shadow-sm">
                        <i class="fas fa-users text-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Admin Count -->
        <div class="flex flex-col bg-white border border-gray-100 shadow-sm rounded-2xl relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="absolute right-0 top-0 w-20 h-20 bg-gradient-to-br from-purple-500/10 to-pink-500/5 rounded-bl-[80px] -z-10 group-hover:scale-110 transition-transform"></div>
            <div class="p-4 sm:p-5">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-[10px] uppercase tracking-wider font-black text-gray-500 mb-1">ผู้ดูแลระบบ</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-gray-900">
                            <?= $totalAdmins ?>
                        </h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shadow-sm border border-purple-100">
                        <i class="fas fa-shield-halved text-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Academic Count -->
        <div class="flex flex-col bg-white border border-gray-100 shadow-sm rounded-2xl relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="absolute right-0 top-0 w-20 h-20 bg-gradient-to-br from-blue-500/10 to-indigo-500/5 rounded-bl-[80px] -z-10 group-hover:scale-110 transition-transform"></div>
            <div class="p-4 sm:p-5">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-[10px] uppercase tracking-wider font-black text-gray-500 mb-1">ฝ่ายวิชาการ</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-gray-900">
                            <?= $totalAcademic ?? 0 ?>
                        </h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shadow-sm border border-blue-100">
                        <i class="fas fa-graduation-cap text-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Personnel Count -->
        <div class="flex flex-col bg-white border border-gray-100 shadow-sm rounded-2xl relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="absolute right-0 top-0 w-20 h-20 bg-gradient-to-br from-emerald-500/10 to-teal-500/5 rounded-bl-[80px] -z-10 group-hover:scale-110 transition-transform"></div>
            <div class="p-4 sm:p-5">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-[10px] uppercase tracking-wider font-black text-gray-500 mb-1">บริหารงานบุคคล</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-gray-900">
                            <?= $totalPersonnel ?? 0 ?>
                        </h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shadow-sm border border-emerald-100">
                        <i class="fas fa-user-tie text-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- General Affairs Count -->
        <div class="flex flex-col bg-white border border-gray-100 shadow-sm rounded-2xl relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="absolute right-0 top-0 w-20 h-20 bg-gradient-to-br from-amber-500/10 to-orange-500/5 rounded-bl-[80px] -z-10 group-hover:scale-110 transition-transform"></div>
            <div class="p-4 sm:p-5">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-[10px] uppercase tracking-wider font-black text-gray-500 mb-1">บริหารงานทั่วไป</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-gray-900">
                            <?= $totalGeneral ?? 0 ?>
                        </h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shadow-sm border border-amber-100">
                        <i class="fas fa-building-columns text-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- User Count -->
        <div class="flex flex-col bg-white border border-gray-100 shadow-sm rounded-2xl relative overflow-hidden group hover:shadow-md transition-shadow">
            <div class="absolute right-0 top-0 w-20 h-20 bg-gradient-to-br from-orange-500/10 to-yellow-500/5 rounded-bl-[80px] -z-10 group-hover:scale-110 transition-transform"></div>
            <div class="p-4 sm:p-5">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-[10px] uppercase tracking-wider font-black text-gray-500 mb-1">ผู้ใช้ทั่วไป</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-gray-900">
                            <?= $totalRegularUsers ?>
                        </h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center shadow-sm border border-orange-100">
                        <i class="fas fa-user text-lg"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Users Table Section -->
    <div class="flex flex-col">
        <div class="-m-1.5 overflow-x-auto">
            <div class="p-1.5 min-w-full inline-block align-middle">
                <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
                    
                    <!-- Table Header -->
                    <div class="px-6 py-5 grid gap-3 md:flex md:justify-between md:items-center border-b border-gray-100 bg-gray-50/50">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900"><i class="fas fa-list-ul mr-2 text-primary"></i>รายชื่อผู้ใช้งาน</h2>
                        </div>
                        <div>
                            <button onclick="refreshUsers()" class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-bold rounded-xl border border-gray-200 bg-white text-gray-700 shadow-sm hover:bg-gray-50 hover:text-primary transition-colors focus:outline-none focus:ring-2 focus:ring-gray-200">
                                <i class="fas fa-rotate"></i> รีเฟรชข้อมูล
                            </button>
                        </div>
                    </div>

                    <!-- Table Content -->
                    <table class="min-w-full divide-y divide-gray-200" id="usersTable">
                        <thead class="bg-white">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-wider"><i class="fas fa-id-badge text-gray-400 mr-1.5"></i>ชื่อ - นามสกุล</th>
                                <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-wider"><i class="fas fa-envelope text-gray-400 mr-1.5"></i>อีเมล</th>
                                <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-wider"><i class="fas fa-shield-alt text-gray-400 mr-1.5"></i>สิทธิ์การใช้งาน</th>
                                <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-wider"><i class="fas fa-check-circle text-gray-400 mr-1.5"></i>สถานะ</th>
                                <th scope="col" class="px-6 py-4 text-start text-[11px] font-black text-gray-500 uppercase tracking-wider hidden lg:table-cell"><i class="far fa-calendar-alt text-gray-400 mr-1.5"></i>วันที่สมัคร</th>
                                <th scope="col" class="px-6 py-4 text-end text-[11px] font-black text-gray-500 uppercase tracking-wider"><i class="fas fa-cogs text-gray-400 mr-1.5"></i>จัดการ</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody" class="divide-y divide-gray-100 bg-white">
                            <?php foreach ($users as $index => $u): ?>
                            <?php
                                $userId = (string) $u['_id'];
                                $isCurrentUser = ($userId === $_SESSION['user_id']);
                                $createdAt = isset($u['created_at']) ? $u['created_at']->toDateTime()->format('d/m/Y') : '-';
                            ?>
                            <tr class="hover:bg-primary-light/30 transition-colors group" data-user-id="<?= $userId ?>">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-x-3">
                                        <span class="inline-flex items-center justify-center h-10 w-10 rounded-xl bg-gradient-to-br from-gray-100 to-gray-200 text-gray-600 font-bold text-sm border border-gray-200 shadow-sm group-hover:from-primary/20 group-hover:to-primary/10 group-hover:text-primary group-hover:border-primary/20 transition-all">
                                            <?= mb_strtoupper(mb_substr($u['first_name'], 0, 1, 'UTF-8'), 'UTF-8') ?>
                                        </span>
                                        <div class="grow">
                                            <span class="block text-sm font-bold text-gray-900"><?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?></span>
                                            <span class="block text-xs font-medium text-gray-600">@<?= htmlspecialchars($u['username']) ?></span>
                                            <span class="block text-[9px] font-mono text-gray-400 mt-1 uppercase tracking-wider" title="MongoDB Object ID"><i class="fas fa-fingerprint mr-1"></i><?= $userId ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-600"><?= htmlspecialchars($u['email']) ?></div>
                                </td>
                                <td class="h-px w-px whitespace-nowrap">
                                    <div class="px-6 py-3">
                                        <?php if ($u['role'] === 'admin'): ?>
                                            <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md text-xs font-bold bg-purple-50 text-purple-700 border border-purple-100">
                                                <i class="fas fa-shield-halved"></i> ผู้ดูแลระบบ
                                            </span>
                                        <?php elseif ($u['role'] === 'academic'): ?>
                                            <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md text-xs font-bold bg-blue-50 text-blue-700 border border-blue-100">
                                                <i class="fas fa-graduation-cap"></i> ฝ่ายวิชาการ
                                            </span>
                                        <?php elseif ($u['role'] === 'personnel'): ?>
                                            <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">
                                                <i class="fas fa-user-tie"></i> บริหารงานบุคคล
                                            </span>
                                        <?php elseif ($u['role'] === 'general'): ?>
                                            <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md text-xs font-bold bg-amber-50 text-amber-700 border border-amber-100">
                                                <i class="fas fa-building-columns"></i> บริหารงานทั่วไป
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md text-xs font-bold bg-gray-50 text-gray-700 border border-gray-200">
                                                <i class="fas fa-user"></i> ผู้ใช้ทั่วไป
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($u['is_approved'] ?? true): ?>
                                        <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md text-xs font-bold bg-green-50 text-green-700 border border-green-100">
                                            <i class="fas fa-check"></i> อนุมัติแล้ว
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-md text-xs font-bold bg-amber-50 text-amber-700 border border-amber-100">
                                            <i class="fas fa-clock"></i> รออนุมัติ
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="h-px w-px whitespace-nowrap hidden lg:table-cell">
                                    <div class="px-6 py-3">
                                        <?php
                                            $createdAtStr = isset($u['created_at']) && $u['created_at'] instanceof MongoDB\BSON\UTCDateTime 
                                                ? $u['created_at']->toDateTime()->setTimezone(new DateTimeZone('Asia/Bangkok'))->format('d M Y') : '-';
                                            $createdTimeStr = isset($u['created_at']) && $u['created_at'] instanceof MongoDB\BSON\UTCDateTime 
                                                ? $u['created_at']->toDateTime()->setTimezone(new DateTimeZone('Asia/Bangkok'))->format('H:i') : '-';
                                        ?>
                                        <span class="block text-sm text-gray-900 font-medium"><i class="far fa-calendar text-gray-400 mr-1.5"></i><?= $createdAtStr ?></span>
                                        <span class="block text-xs text-gray-500 mt-0.5"><i class="far fa-clock text-gray-300 mr-1.5"></i><?= $createdTimeStr ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-end">
                                    <?php if (!$isCurrentUser): ?>
                                    <?php $canManage = \App\Middleware\Auth::isAdmin() || ($u['role'] !== 'admin'); ?>
                                    <?php if ($canManage): ?>
                                    <div class="inline-flex gap-x-2">
                                        <?php if (!($u['is_approved'] ?? true)): ?>
                                        <button onclick="approveUser('<?= $userId ?>', '<?= htmlspecialchars($u['username']) ?>')" class="text-xs py-1.5 px-2.5 rounded-lg bg-green-50 text-green-600 hover:bg-green-600 hover:text-white font-bold border border-green-200 transition-colors" title="อนุมัติผู้ใช้งาน">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <?php endif; ?>
                                        
                                        <button onclick="selectAndChangeRole('<?= $userId ?>', '<?= htmlspecialchars($u['username']) ?>', '<?= $u['role'] ?>')" class="text-xs py-1.5 px-2.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white font-bold border border-blue-200 transition-colors inline-flex items-center gap-1" title="เปลี่ยนสิทธิ์การใช้งาน">
                                            <i class="fas fa-user-gear"></i> เปลี่ยนสิทธิ์
                                        </button>
                                        
                                        <button onclick="deleteUser('<?= $userId ?>', '<?= htmlspecialchars($u['username']) ?>')" class="text-xs py-1.5 px-2.5 rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white font-bold border border-red-100 transition-colors" title="ลบผู้ใช้">
                                            <i class="fas fa-trash-can"></i>
                                        </button>
                                    </div>
                                    <?php else: ?>
                                    <span class="inline-flex items-center gap-x-1 py-1 px-2 rounded-lg text-xs font-semibold bg-gray-100 text-gray-500 border border-gray-200" title="เฉพาะผู้ดูแลระบบเท่านั้นที่สามารถจัดการบัญชีผู้ดูแลระบบได้">
                                        <i class="fas fa-lock text-[10px]"></i> ผู้ดูแลระบบ
                                    </span>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    <span class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-lg text-xs font-bold bg-green-50 text-green-600 border border-green-100">
                                        <i class="fas fa-check-circle"></i> บัญชีของคุณ
                                    </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <!-- Table Footer / Empty State -->
                    <?php if (empty($users)): ?>
                    <div class="p-10 text-center">
                        <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-50 mb-4 border border-gray-100">
                            <i class="fas fa-users-slash text-2xl text-gray-400"></i>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900">ไม่พบข้อมูลผู้ใช้งาน</h3>
                        <p class="text-sm text-gray-600 mt-1">ระบบยังไม่มีผู้ใช้งานท่านอื่นในขณะนี้</p>
                    </div>
                    <?php else: ?>
                    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                        <p class="text-sm font-medium text-gray-600">
                            แสดงข้อมูลทั้งหมด <span class="font-black text-gray-900"><?= count($users) ?></span> รายการ
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
