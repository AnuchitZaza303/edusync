<?php
$sysSettings = \App\Models\SystemSetting::getAll();
$appLogo = $sysSettings['app_logo'] ?? '';
$appName = htmlspecialchars($sysSettings['app_name'] ?? 'EduSync');
$appNameTh = htmlspecialchars($sysSettings['app_name_th'] ?? 'ระบบบริหารจัดการธุรการชั้นเรียน');
?>
<div class="flex items-center justify-center py-4 px-4 sm:px-6 lg:px-8 relative z-10 overflow-hidden min-h-[70vh]">
    <!-- Ambient Background Decorations -->
    <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] rounded-full bg-primary/5 blur-3xl -z-10"></div>
    <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] rounded-full bg-accent/5 blur-3xl -z-10"></div>

    <div class="w-full max-w-md bg-white/95 backdrop-blur-xl border border-gray-100 rounded-2xl shadow-xl animate-slide-up relative">
        <div class="p-4 sm:p-6">
            <div class="text-center mb-5">
                <!-- System Logo -->
                <div class="inline-flex items-center justify-center mb-3">
                    <?php if ($appLogo): ?>
                        <div class="w-24 h-24 flex items-center justify-center transform hover:scale-105 transition-all">
                            <img src="<?= BASE_URL . $appLogo ?>" alt="<?= $appName ?>" class="max-w-full max-h-full object-contain drop-shadow-lg">
                        </div>
                    <?php else: ?>
                        <div class="w-16 h-16 bg-gradient-to-tr from-primary to-accent rounded-2xl flex items-center justify-center shadow-lg shadow-primary/30 transform hover:scale-105 transition-all">
                            <i class="fas fa-graduation-cap text-3xl sm:text-4xl text-white"></i>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- System Title -->
                <div class="flex flex-col items-center justify-center mb-2">
                    <span class="text-2xl font-black bg-gradient-to-r from-primary to-accent bg-clip-text text-transparent leading-tight"><?= $appName ?></span>
                    <?php if (!empty($appNameTh)): ?>
                        <span class="text-xs font-bold text-gray-500 mt-0.5"><?= $appNameTh ?></span>
                    <?php endif; ?>
                </div>

                <h1 class="block text-lg font-black text-gray-800 tracking-tight mt-3">เข้าสู่ระบบ (Sign in)</h1>
                <p class="mt-1 text-sm font-medium text-gray-500">
                    ยังไม่มีบัญชีผู้ใช้งานใช่หรือไม่?
                    <a class="text-primary decoration-2 hover:underline font-bold focus:outline-none focus:underline transition-all" href="<?= BASE_URL ?>/register">
                        สมัครสมาชิกที่นี่
                    </a>
                </p>
            </div>

            <div class="mt-4">
                <!-- Form -->
                <form id="loginForm" method="POST" action="<?= BASE_URL ?>/login" novalidate>
                    <div class="grid gap-y-4">
                        
                        <!-- Username -->
                        <div>
                            <label for="username" class="block text-xs font-bold text-gray-600 uppercase tracking-wide mb-2"><i class="fas fa-user text-primary mr-1"></i> ชื่อผู้ใช้งาน (Username)</label>
                            <div class="relative">
                                <input type="text" id="username" name="username" class="py-2.5 px-3 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary border shadow-sm transition-all focus:bg-white bg-gray-50 hover:bg-white" required placeholder="กรอกชื่อผู้ใช้งาน">
                            </div>
                        </div>
                        
                        <!-- Password -->
                        <div>
                            <div class="flex justify-between items-center">
                                <label for="password" class="block text-xs font-bold text-gray-600 uppercase tracking-wide mb-2"><i class="fas fa-lock text-primary mr-1"></i> รหัสผ่าน (Password)</label>
                            </div>
                            <div class="relative">
                                <input type="password" id="password" name="password" class="py-2.5 px-3 block w-full border-gray-200 rounded-xl text-sm focus:border-primary focus:ring-primary border shadow-sm transition-all focus:bg-white bg-gray-50 hover:bg-white" required placeholder="กรอกรหัสผ่าน">
                                <button type="button" onclick="togglePassword('password', this)" class="absolute inset-y-0 end-0 flex items-center px-4 text-gray-400 hover:text-primary transition focus:outline-none">
                                    <i class="fas fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <!-- reCAPTCHA v3 Token -->
                        <input type="hidden" name="recaptcha_token" id="recaptcha_token" value="">
                        
                        <!-- Google reCAPTCHA v3 Script -->
                        <script src="https://www.google.com/recaptcha/api.js?render=6LcoSoMtAAAAAFKOk9kN3HJC-89__UN1vDeWFPxg"></script>
                        <!-- Submit button -->
                        <button type="submit" id="loginBtn" class="w-full py-2.5 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-bold rounded-xl border border-transparent bg-primary text-white hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none mt-2 shadow-md shadow-primary/30 transform active:scale-[0.98] transition-all">
                            <i class="fas fa-right-to-bracket text-lg"></i> เข้าสู่ระบบ
                        </button>
                    </div>
                </form>
                <!-- End Form -->
            </div>
        </div>
    </div>
</div>
