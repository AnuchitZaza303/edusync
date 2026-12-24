<?php 
$currentUser = \App\Middleware\Auth::user(); 
$isAdmin = \App\Middleware\Auth::isAdmin();
$roleName = \App\Models\User::getRoleLabel($currentUser['role'] ?? '');
$sysSettings = \App\Models\SystemSetting::getAll();
$appName = htmlspecialchars($sysSettings['app_name'] ?? 'EduSync');
$appDesc = htmlspecialchars($sysSettings['app_description'] ?? 'ระบบบริหารจัดการสถานศึกษาที่ช่วยให้การทำงานของคุณง่ายและเป็นระบบมากขึ้น');
?>
<?php if (\App\Middleware\Auth::isLoggedIn()): ?>
    <!-- Dashboard View for Logged-in Users -->
    <div class="h-full py-6 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto animate-fade-in">
        
        <!-- Statistics Dashboard -->
        <div class="mt-0 mb-6">
            <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                <i class="fas fa-chart-pie text-blue-500"></i> สถิติภาพรวมนักเรียน (Overview)
            </h2>
            
            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
                <!-- Total Students -->
                <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-sm font-bold text-gray-500 mb-1">นักเรียนทั้งหมด</p>
                        <h3 class="text-3xl font-black text-gray-900"><?= number_format($totalStudents) ?> <span class="text-base font-bold text-gray-500">คน</span></h3>
                    </div>
                    <div class="w-14 h-14 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center shadow-inner">
                        <i class="fas fa-users text-2xl"></i>
                    </div>
                </div>

                <!-- Total Boys -->
                <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-sm font-bold text-gray-500 mb-1">นักเรียนชาย</p>
                        <h3 class="text-3xl font-black text-blue-600"><?= number_format($totalBoys) ?> <span class="text-base font-bold text-gray-500">คน</span></h3>
                    </div>
                    <div class="w-14 h-14 bg-blue-50 text-blue-500 rounded-2xl flex items-center justify-center shadow-inner">
                        <i class="fas fa-male text-3xl"></i>
                    </div>
                </div>

                <!-- Total Girls -->
                <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-sm font-bold text-gray-500 mb-1">นักเรียนหญิง</p>
                        <h3 class="text-3xl font-black text-pink-500"><?= number_format($totalGirls) ?> <span class="text-base font-bold text-gray-500">คน</span></h3>
                    </div>
                    <div class="w-14 h-14 bg-pink-50 text-pink-500 rounded-2xl flex items-center justify-center shadow-inner">
                        <i class="fas fa-female text-3xl"></i>
                    </div>
                </div>
            </div>

            <!-- Class Breakdown -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                    <h3 class="font-bold text-gray-800">ข้อมูลนักเรียนแยกตามชั้นเรียน</h3>
                    <span class="text-xs font-bold text-gray-500 bg-gray-200/50 px-2.5 py-1 rounded-md"><?= count($classStats) ?> ห้องเรียน</span>
                </div>
                <div class="p-6">
                    <?php if (empty($classStats)): ?>
                        <div class="text-center py-8 text-gray-400">
                            <i class="fas fa-folder-open text-4xl mb-3 opacity-50"></i>
                            <p class="font-medium text-sm">ยังไม่มีข้อมูลชั้นเรียนในระบบ</p>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-x-12 gap-y-6">
                            <?php 
                            // Find the max students in a class to scale the progress bars
                            $maxStudents = 1;
                            foreach ($classStats as $stats) {
                                if ($stats['total'] > $maxStudents) {
                                    $maxStudents = $stats['total'];
                                }
                            }
                            
                            foreach ($classStats as $className => $stats): 
                                $total = $stats['total'];
                                $boys = $stats['boys'];
                                $girls = $stats['girls'];
                                
                                // Calculate percentages for the bar (relative to max students)
                                $widthPercent = ($total / $maxStudents) * 100;
                                
                                // Calculate internal percentages (boys vs girls)
                                $boyPercent = $total > 0 ? ($boys / $total) * 100 : 0;
                                $girlPercent = $total > 0 ? ($girls / $total) * 100 : 0;
                            ?>
                                <div class="group">
                                    <div class="flex justify-between items-end mb-2">
                                        <div class="flex items-center gap-2">
                                            <span class="font-black text-gray-700 w-16"><?= htmlspecialchars($className) ?></span>
                                            <?php if ($total > 0): ?>
                                            <span class="text-[10px] font-bold text-gray-400">ชาย <?= $boys ?> / หญิง <?= $girls ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="font-black text-primary"><?= $total ?> <span class="text-xs font-bold text-gray-400">คน</span></div>
                                    </div>
                                    <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden flex shadow-inner group-hover:bg-gray-200 transition-colors">
                                        <?php if ($total > 0): ?>
                                            <div class="bg-blue-500 h-full transition-all duration-1000 ease-out relative" style="width: <?= $boyPercent * ($widthPercent / 100) ?>%">
                                                <div class="absolute inset-0 bg-white/20"></div>
                                            </div>
                                            <div class="bg-pink-400 h-full transition-all duration-1000 ease-out relative" style="width: <?= $girlPercent * ($widthPercent / 100) ?>%">
                                                <div class="absolute inset-0 bg-black/5"></div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Daily Chart -->
            <div class="mt-6 mb-6">
                <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-chart-line text-green-500"></i> สถิติการทำกิจกรรมรายวัน (เดือนนี้)
                </h2>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
                    <div class="relative h-80 w-full">
                        <canvas id="dailyActivityChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Chart Script -->
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const ctx = document.getElementById('dailyActivityChart').getContext('2d');
                    const chartData = <?= json_encode($dailyChartData ?? []) ?>;
                    
                    if (chartData && chartData.labels && chartData.labels.length > 0) {
                        new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: chartData.labels,
                                datasets: [
                                    {
                                        label: 'มาเรียน',
                                        data: chartData.attendance,
                                        borderColor: '#22c55e',
                                        backgroundColor: 'rgba(34, 197, 94, 0.1)',
                                        borderWidth: 2,
                                        tension: 0.3,
                                        fill: true
                                    },
                                    {
                                        label: 'ดื่มนม',
                                        data: chartData.milk,
                                        borderColor: '#3b82f6',
                                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                        borderWidth: 2,
                                        tension: 0.3,
                                        fill: true
                                    },
                                    {
                                        label: 'อาหารกลางวัน',
                                        data: chartData.lunch,
                                        borderColor: '#f59e0b',
                                        backgroundColor: 'rgba(245, 158, 11, 0.1)',
                                        borderWidth: 2,
                                        tension: 0.3,
                                        fill: true
                                    },
                                    {
                                        label: 'แปรงฟัน',
                                        data: chartData.toothbrush,
                                        borderColor: '#ef4444',
                                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                                        borderWidth: 2,
                                        tension: 0.3,
                                        fill: true
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        position: 'top',
                                        labels: {
                                            font: { family: 'Inter, Sarabun, sans-serif', size: 13 }
                                        }
                                    }
                                },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: {
                                            precision: 0,
                                            font: { family: 'Inter, Sarabun, sans-serif' }
                                        }
                                    },
                                    x: {
                                        ticks: {
                                            font: { family: 'Inter, Sarabun, sans-serif' }
                                        }
                                    }
                                }
                            }
                        });
                    }
                });
            </script>

        </div>
    </div>

<?php else: ?>
    <!-- Guest View: Hero Section -->
    <div class="h-full flex flex-col items-center justify-center py-6 px-4 min-h-[70vh] relative">
        
        <!-- Hero Section Container (Glassmorphism) -->
        <div class="text-center w-full max-w-3xl mx-auto bg-white/60 backdrop-blur-xl border border-white/50 shadow-[0_8px_30px_rgb(0,0,0,0.04)] rounded-3xl p-6 md:p-8 space-y-6 relative overflow-hidden">
            
            <!-- Background decorative elements for hero -->
            <div class="absolute -top-16 -right-16 w-32 h-32 bg-gradient-to-br from-primary/20 to-accent/20 rounded-full blur-2xl opacity-60 pointer-events-none"></div>
            <div class="absolute -bottom-16 -left-16 w-32 h-32 bg-gradient-to-tr from-blue-300/20 to-purple-300/20 rounded-full blur-2xl opacity-60 pointer-events-none"></div>

            <div class="relative z-10 space-y-8">
                <!-- Badge / Notification -->
                <div class="flex justify-center animate-[bounce_3s_ease-in-out_infinite]">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-blue-50 border border-blue-100/50 shadow-sm text-xs font-medium text-blue-600">
                        <span class="flex h-2 w-2 relative">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-blue-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-blue-500"></span>
                        </span>
                        ยินดีต้อนรับสู่ระบบเวอร์ชันล่าสุด ✨
                    </div>
                </div>

                <!-- Welcome Icon -->
                <div class="flex justify-center relative">
                    <div class="absolute inset-0 bg-primary/20 blur-2xl rounded-full scale-150 pointer-events-none"></div>
                    <?php if ($appLogo): ?>
                        <div class="relative inline-flex items-center justify-center w-20 h-20 rounded-full bg-white/80 backdrop-blur-sm border border-white shadow-2xl shadow-primary/20 group hover:scale-110 transition-all duration-500 overflow-hidden p-1.5 z-10">
                            <img src="<?= BASE_URL . $appLogo ?>" alt="Logo" class="max-w-full max-h-full object-contain group-hover:rotate-[5deg] transition-transform duration-500">
                        </div>
                    <?php else: ?>
                        <div class="relative inline-flex items-center justify-center w-20 h-20 rounded-full bg-gradient-to-tr from-primary/10 via-white to-accent/10 border-4 border-white shadow-2xl shadow-primary/20 group hover:scale-110 transition-all duration-500 z-10 overflow-hidden">
                            <div class="absolute inset-0 bg-gradient-to-tr from-primary to-accent opacity-0 group-hover:opacity-10 transition-opacity duration-500 pointer-events-none"></div>
                            <i class="fas fa-graduation-cap text-4xl text-primary group-hover:scale-110 transition-transform duration-500"></i>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Greeting -->
                <div class="space-y-4">
                    <h1 class="text-3xl md:text-5xl font-black tracking-tight text-gray-900 leading-tight">
                        ระบบบริหารสถานศึกษา<br/>
                        <span class="bg-gradient-to-r from-primary via-blue-500 to-accent bg-clip-text text-transparent inline-block pb-1"><?= $appName ?></span>
                    </h1>
                    <p class="text-base md:text-lg text-gray-500 font-medium max-w-2xl mx-auto leading-relaxed">
                        <?= $appDesc ?>
                    </p>
                </div>

                <div class="h-px w-24 bg-gradient-to-r from-transparent via-gray-300 to-transparent mx-auto"></div>

                <div class="text-lg text-gray-600">
                    <p class="font-bold text-gray-800">ยินดีต้อนรับบุคคลทั่วไปเข้าสู่ระบบ</p>
                    <p class="text-sm text-gray-500 mt-1">กรุณาเข้าสู่ระบบเพื่อใช้งานฟังก์ชันต่างๆ อย่างเต็มรูปแบบ</p>
                </div>
            </div>
        </div>

        <!-- Guest View: Login CTA and Features -->
        <div class="w-full max-w-3xl mx-auto mt-6 relative z-10 animate-fade-in" style="animation-delay: 0.2s;">
            <div class="space-y-8">
                <div class="flex flex-col sm:flex-row justify-center items-center gap-4">
                    <a href="<?= BASE_URL ?>/login" class="group relative inline-flex items-center justify-center gap-3 px-6 py-3 bg-primary text-white font-bold rounded-xl overflow-hidden hover:-translate-y-1 shadow-md shadow-primary/30 hover:shadow-lg hover:shadow-primary/40 transition-all duration-300 w-full sm:w-auto">
                        <div class="absolute inset-0 w-full h-full bg-gradient-to-r from-primary to-accent opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></div>
                        <i class="fas fa-sign-in-alt text-lg relative z-10 group-hover:scale-110 transition-transform"></i>
                        <span class="relative z-10 text-base">เข้าสู่ระบบทันที</span>
                    </a>
                    
                    <a href="#" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-white text-gray-700 font-bold rounded-xl border border-gray-200 hover:bg-gray-50 hover:-translate-y-1 transition-all duration-300 w-full sm:w-auto shadow-sm">
                        <i class="far fa-file-alt text-gray-400"></i>
                        <span>คู่มือการใช้งาน</span>
                    </a>
                </div>

                <!-- Features Highlights -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-6 border-t border-gray-200/60">
                    <div class="bg-white/60 backdrop-blur-sm p-5 rounded-2xl border border-white shadow-sm hover:-translate-y-1 hover:shadow-md hover:shadow-blue-500/5 transition-all duration-300 text-center group">
                        <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-xl flex items-center justify-center mx-auto mb-4 text-xl group-hover:scale-110 group-hover:bg-blue-600 group-hover:text-white transition-all duration-300">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <h4 class="font-bold text-gray-900 mb-1 text-base">จัดการง่ายและรวดเร็ว</h4>
                        <p class="text-xs text-gray-500 leading-relaxed">บริหารข้อมูลนักเรียน บุคลากร และชั้นเรียนได้ครบจบในที่เดียว</p>
                    </div>
                    
                    <div class="bg-white/60 backdrop-blur-sm p-5 rounded-2xl border border-white shadow-sm hover:-translate-y-1 hover:shadow-md hover:shadow-green-500/5 transition-all duration-300 text-center group">
                        <div class="w-12 h-12 bg-green-100 text-green-600 rounded-xl flex items-center justify-center mx-auto mb-4 text-xl group-hover:scale-110 group-hover:bg-green-600 group-hover:text-white transition-all duration-300">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4 class="font-bold text-gray-900 mb-1 text-base">ปลอดภัยและเสถียร</h4>
                        <p class="text-xs text-gray-500 leading-relaxed">เก็บรักษาข้อมูลอย่างเป็นระบบ ป้องกันการเข้าถึงที่ไม่พึงประสงค์</p>
                    </div>
                    
                    <div class="bg-white/60 backdrop-blur-sm p-5 rounded-2xl border border-white shadow-sm hover:-translate-y-1 hover:shadow-md hover:shadow-purple-500/5 transition-all duration-300 text-center group">
                        <div class="w-12 h-12 bg-purple-100 text-purple-600 rounded-xl flex items-center justify-center mx-auto mb-4 text-xl group-hover:scale-110 group-hover:bg-purple-600 group-hover:text-white transition-all duration-300">
                            <i class="fas fa-laptop-house"></i>
                        </div>
                        <h4 class="font-bold text-gray-900 mb-1 text-base">รองรับทุกอุปกรณ์</h4>
                        <p class="text-xs text-gray-500 leading-relaxed">ใช้งานได้สะดวกทั้งบนคอมพิวเตอร์ แท็บเล็ต และโทรศัพท์มือถือ</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
