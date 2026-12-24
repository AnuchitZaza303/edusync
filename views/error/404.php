<div class="h-full flex items-center justify-center py-10">
    <div class="text-center max-w-lg w-full flex flex-col items-center">
        <!-- SVG Illustration (Stylized Magnifying Glass / 404) -->
        <div class="mb-10 relative">
            <svg width="280" height="200" viewBox="0 0 280 200" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Hole -->
                <ellipse cx="140" cy="170" rx="60" ry="15" fill="#4ade80" fill-opacity="0.2"/>
                <ellipse cx="140" cy="170" rx="40" ry="8" fill="#22c55e" fill-opacity="0.4"/>
                <ellipse cx="140" cy="170" rx="20" ry="4" fill="#166534" fill-opacity="0.8"/>
                
                <!-- Character Placeholder (Abstract shapes representing the person) -->
                <!-- Legs -->
                <path d="M120 160 L140 80 L160 160" stroke="#3b82f6" stroke-width="24" stroke-linecap="round" stroke-linejoin="round"/>
                <!-- Shoes -->
                <path d="M110 160 H130" stroke="#f97316" stroke-width="12" stroke-linecap="round"/>
                <path d="M150 160 H170" stroke="#f97316" stroke-width="12" stroke-linecap="round"/>
                
                <!-- Body / Hair (Spiky Orange) -->
                <path d="M140 100 C 100 100 80 60 90 40 C 100 60 110 30 130 30 C 140 50 160 20 170 40 C 180 50 190 70 190 90 Z" fill="#ff4500"/>
                <path d="M90 40 L80 20 L100 35 L110 10 L130 30 L150 5 L160 30 L180 15 L175 40 L200 30 L190 60" stroke="#ff4500" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
                
                <!-- Face -->
                <circle cx="105" cy="75" r="12" fill="#fca5a5"/>
                <!-- Eye -->
                <circle cx="100" cy="72" r="2" fill="#000"/>
                
                <!-- Arm holding magnifying glass -->
                <path d="M130 80 L110 100" stroke="#ff4500" stroke-width="16" stroke-linecap="round"/>
                <!-- Hand -->
                <circle cx="105" cy="105" r="8" fill="#fca5a5"/>
                
                <!-- Magnifying Glass -->
                <path d="M105 105 L115 115" stroke="#3b82f6" stroke-width="6" stroke-linecap="round"/>
                <circle cx="95" cy="95" r="14" fill="#60a5fa" fill-opacity="0.5" stroke="#3b82f6" stroke-width="4"/>
            </svg>
        </div>

        <h1 class="text-3xl sm:text-[32px] font-black text-gray-900 mb-3 tracking-tight">ไม่พบหน้าที่ต้องการ</h1>
        <p class="text-[15px] text-gray-500 mb-8 leading-relaxed max-w-sm mx-auto font-medium">
            หน้าเว็บที่คุณกำลังมองหาอาจถูกย้าย ลบ เปลี่ยนชื่อ หรือไม่มีอยู่จริงในระบบ
        </p>

        <a href="<?= BASE_URL ?>/" class="inline-flex items-center gap-2 justify-center px-7 py-3 bg-[#6366f1] text-white text-sm font-semibold rounded-xl shadow-sm hover:bg-[#4f46e5] hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
            <i class="fas fa-home"></i> กลับหน้าหลัก
        </a>
    </div>
</div>
