<div class="h-full flex flex-col items-center justify-center py-6 px-4 min-h-[70vh] relative animate-fade-in">
    <div class="text-center w-full max-w-lg mx-auto bg-white/90 backdrop-blur-xl border border-gray-100 shadow-xl rounded-3xl p-8 md:p-12 space-y-6 relative overflow-hidden">
        
        <div class="absolute -top-16 -right-16 w-32 h-32 bg-gradient-to-br from-amber-200/40 to-orange-200/40 rounded-full blur-2xl opacity-60 pointer-events-none"></div>
        <div class="absolute -bottom-16 -left-16 w-32 h-32 bg-gradient-to-tr from-yellow-100/40 to-amber-100/40 rounded-full blur-2xl opacity-60 pointer-events-none"></div>

        <div class="relative z-10 flex flex-col items-center space-y-6">
            
            <div class="w-24 h-24 bg-amber-50 text-amber-500 rounded-full flex items-center justify-center mb-2 shadow-inner border border-amber-100 relative">
                <div class="absolute inset-0 bg-amber-400 rounded-full animate-ping opacity-20"></div>
                <i class="fas fa-hourglass-half text-4xl animate-[spin_3s_ease-in-out_infinite]"></i>
            </div>
            
            <div>
                <h2 class="text-2xl md:text-3xl font-black text-gray-900 tracking-tight mb-2">รอการอนุมัติบัญชี</h2>
                <p class="text-gray-500 font-medium">บัญชีของคุณกำลังรอการตรวจสอบและอนุมัติจากผู้ดูแลระบบ</p>
            </div>
            
            <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm text-blue-700 w-full text-left flex items-start gap-3">
                <i class="fas fa-info-circle text-blue-500 text-lg mt-0.5 shrink-0"></i>
                <p>เพื่อความปลอดภัยของข้อมูลในระบบ ผู้ดูแลระบบจำเป็นต้องตรวจสอบและยืนยันตัวตนของคุณก่อนจึงจะสามารถเข้าใช้งานส่วนอื่นๆ ได้ กรุณารอหรือติดต่อผู้ดูแลระบบ</p>
            </div>

            <div class="pt-4 w-full">
                <a href="<?= BASE_URL ?>/logout" class="block w-full text-center px-6 py-3 bg-white text-gray-700 font-bold rounded-xl border border-gray-200 hover:bg-gray-50 hover:text-red-600 transition-all shadow-sm">
                    <i class="fas fa-sign-out-alt mr-2"></i> ออกจากระบบ
                </a>
            </div>
        </div>
    </div>
</div>
