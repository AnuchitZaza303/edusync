<?php
/**
 * EduSync - Partial: PP5 Statistics Cards + Quick Toolbar
 * 4 การ์ดสรุปสถิติ: จำนวนนักเรียน, ดีเยี่ยม, ดี, ผ่านเกณฑ์
 * และแถบเครื่องมือให้คะแนนเร็ว/ค้นหา
 */
?>

<!-- Overview Statistics Summary (4 Cards) (ซ่อนตอนพิมพ์) -->
<div class="print:hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <!-- จำนวนนักเรียนทั้งหมด -->
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center justify-between">
        <div>
            <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">นักเรียนในชั้นเรียน</p>
            <div class="flex items-baseline gap-2 mt-1">
                <h3 class="text-2xl font-black text-gray-900"><?= $totalStudents ?></h3>
                <span class="text-xs font-bold text-gray-400">คน</span>
            </div>
            <p class="text-[11px] text-gray-400 mt-1 font-medium">
                <i class="fas fa-check-circle text-emerald-500 mr-1"></i>ประเมินแล้ว <b id="statAssessed"><?= $assessedCount ?></b> / <?= $totalStudents ?> คน
            </p>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-primary text-xl">
            <i class="fas fa-user-graduate"></i>
        </div>
    </div>

    <!-- ดีเยี่ยม (3) -->
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center justify-between">
        <div>
            <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">ระดับดีเยี่ยม (3)</p>
            <div class="flex items-baseline gap-2 mt-1">
                <h3 class="text-2xl font-black text-emerald-600" id="statLevel3"><?= $activeSummary['counts']['level_3'] ?? 0 ?></h3>
                <span class="text-xs font-bold text-gray-400">คน (<span id="statPct3"><?= $activeSummary['percentages']['level_3'] ?? 0 ?></span>%)</span>
            </div>
            <p class="text-[11px] text-emerald-600/80 mt-1 font-bold">
                คะแนนเฉลี่ย 2.51 - 3.00
            </p>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 text-xl">
            <i class="fas fa-star"></i>
        </div>
    </div>

    <!-- ดี (2) -->
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center justify-between">
        <div>
            <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">ระดับดี (2)</p>
            <div class="flex items-baseline gap-2 mt-1">
                <h3 class="text-2xl font-black text-blue-600" id="statLevel2"><?= $activeSummary['counts']['level_2'] ?? 0 ?></h3>
                <span class="text-xs font-bold text-gray-400">คน (<span id="statPct2"><?= $activeSummary['percentages']['level_2'] ?? 0 ?></span>%)</span>
            </div>
            <p class="text-[11px] text-blue-600/80 mt-1 font-bold">
                คะแนนเฉลี่ย 1.51 - 2.50
            </p>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 text-xl">
            <i class="fas fa-thumbs-up"></i>
        </div>
    </div>

    <!-- สรุปผลผ่านเกณฑ์ -->
    <div class="bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex items-center justify-between">
        <div>
            <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">สรุปผ่านเกณฑ์การประเมิน</p>
            <div class="flex items-baseline gap-2 mt-1">
                <h3 class="text-2xl font-black text-teal-600" id="statPass"><?= $activeSummary['counts']['pass'] ?? 0 ?></h3>
                <span class="text-xs font-bold text-gray-400">คน (<span id="statPassPct"><?= $activeSummary['percentages']['pass'] ?? 0 ?></span>%)</span>
            </div>
            <p class="text-[11px] text-gray-400 mt-1 font-medium">
                ไม่ผ่าน: <b class="text-rose-600" id="statFail"><?= $activeSummary['counts']['level_0'] ?? 0 ?></b> คน
            </p>
        </div>
        <div class="w-12 h-12 rounded-2xl bg-teal-50 border border-teal-100 flex items-center justify-center text-teal-600 text-xl">
            <i class="fas fa-award"></i>
        </div>
    </div>
</div>

<!-- Quick Scoring Toolbar & Search (ซ่อนตอนพิมพ์) -->
<div class="print:hidden bg-white p-5 rounded-2xl border border-gray-100 shadow-[0_4px_20px_rgb(0,0,0,0.03)] flex flex-col md:flex-row md:items-center justify-between gap-4">
    <!-- Search Input -->
    <div class="relative w-full md:w-72">
        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
        <input type="text" id="pp5SearchInput" onkeyup="filterStudentTable()" placeholder="ค้นหารหัสนักเรียน, ชื่อ-นามสกุล..." class="w-full pl-9 pr-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium text-gray-800 placeholder-gray-400 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/10 outline-none transition-all">
    </div>

    <!-- Quick Set Buttons (ช่วยลดภาระครู) -->
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-bold text-gray-400 mr-1"><i class="fas fa-wand-magic-sparkles mr-1 text-primary"></i>ให้คะแนนเร็ว:</span>
        <button type="button" onclick="setQuickScoreAll(3)" class="py-2 px-3 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-bold text-xs transition-all flex items-center gap-1.5" title="ตั้งค่า 3 (ดีเยี่ยม) ให้กับนักเรียนทุกคน">
            <i class="fas fa-star text-emerald-600"></i> ให้ 3 (ดีเยี่ยม) ทุกคน
        </button>
        <button type="button" onclick="setQuickScoreAll(2)" class="py-2 px-3 rounded-xl border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-xs transition-all flex items-center gap-1.5" title="ตั้งค่า 2 (ดี) ให้กับนักเรียนทุกคน">
            <i class="fas fa-thumbs-up text-blue-600"></i> ให้ 2 (ดี) ทุกคน
        </button>
        <button type="button" onclick="saveAllStudentsBatch()" class="py-2 px-4 rounded-xl bg-primary text-white hover:bg-primary-dark font-bold text-xs shadow-md shadow-primary/20 transition-all flex items-center gap-1.5">
            <i class="fas fa-save"></i> บันทึกผล ปพ.5
        </button>
    </div>
</div>
