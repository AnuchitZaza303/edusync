/**
 * ============================================
 * EduSync - Global Admin Auto-Update Notifier & Progress UI
 * ============================================
 * ตรวจสอบอัปเดตจาก GitHub แบบเบื้องหลัง (ใช้แคชฝั่งเซิร์ฟเวอร์ 15 วินาที)
 * แจ้งเตือนเฉพาะ Admin ทุกหน้า ให้เลือก "อัปเดตเลย" หรือ "รอก่อน"
 * พร้อม Progress Bar เรียลไทม์ 7 ขั้นตอน (อัปเดต) / 5 ขั้นตอน (Rollback)
 */
(function () {
    'use strict';

    const SNOOZE_KEY   = 'edusync_admin_update_snooze_v1';
    const SNOOZE_MS    = 4 * 60 * 60 * 1000; // รอก่อน 4 ชั่วโมง (หรือจนกว่าจะมี push ใหม่กว่า)
    const POLL_MS      = 30 * 1000;          // เช็กซ้ำทุก 30 วินาทีเมื่อแท็บเปิดอยู่
    const POLL_IDLE_MS = 180 * 1000;         // ลดความถี่เป็น 3 นาทีหากยังไม่ตั้งค่า/เชื่อมต่อไม่ได้

    let pollTimer = null;
    let currentPollInterval = POLL_MS;
    let cardShownSha = '';
    let isUpdating = false;
    let autoSyncedTabSha = '';

    function getBaseUrl() {
        const meta = document.querySelector('meta[name="base-url"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function getCsrf() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function isOnUpdateTab() {
        try {
            const u = new URL(window.location.href);
            return u.pathname.indexOf('/settings') !== -1 && u.searchParams.get('tab') === 'updates';
        } catch (e) {
            return false;
        }
    }

    function isSnoozedForSha(sha) {
        if (!sha) return false;
        try {
            const raw = localStorage.getItem(SNOOZE_KEY);
            if (!raw) return false;
            const obj = JSON.parse(raw);
            if (!obj || obj.sha !== sha) return false;
            return Date.now() < Number(obj.until || 0);
        } catch (e) {
            return false;
        }
    }

    function setSnoozeForSha(sha) {
        if (!sha) return;
        try {
            localStorage.setItem(SNOOZE_KEY, JSON.stringify({
                sha: sha,
                until: Date.now() + SNOOZE_MS
            }));
        } catch (e) {
            // ignore
        }
    }

    function clearSnooze() {
        try {
            localStorage.removeItem(SNOOZE_KEY);
        } catch (e) {
            // ignore
        }
    }

    function injectStyles() {
        if (document.getElementById('eduSyncAdminUpdStyles')) return;
        const st = document.createElement('style');
        st.id = 'eduSyncAdminUpdStyles';
        st.textContent =
            '@keyframes eduUpdSlideIn{from{opacity:0;transform:translateY(-14px) scale(.97)}to{opacity:1;transform:translateY(0) scale(1)}}' +
            '@keyframes eduUpdPulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.45;transform:scale(1.35)}}' +
            '@keyframes eduProgStripe{0%{background-position:0 0}100%{background-position:36px 0}}' +
            '#eduSyncAdminUpdateCard{position:fixed;right:20px;top:76px;z-index:1090;width:min(410px,calc(100vw - 24px));' +
            'background:rgba(255,255,255,.98);backdrop-filter:blur(16px);border:1.5px solid rgba(79,70,229,.32);' +
            'border-radius:18px;box-shadow:0 18px 45px rgba(15,23,42,.18);padding:16px 18px;animation:eduUpdSlideIn .28s ease-out;}' +
            '.edu-upd-dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:#16a34a;animation:eduUpdPulse 1.6s infinite;}' +
            '.edu-upd-prog-wrap{text-align:left;font-size:13px;}' +
            '.edu-upd-prog-track{height:14px;background:#e2e8f0;border-radius:999px;overflow:hidden;box-shadow:inset 0 1px 2px rgba(15,23,42,.1);}' +
            '.edu-upd-prog-bar{height:100%;width:0%;border-radius:999px;transition:width .32s ease;' +
            'background-image:linear-gradient(45deg,rgba(255,255,255,.22) 25%,transparent 25%,transparent 50%,rgba(255,255,255,.22) 50%,rgba(255,255,255,.22) 75%,transparent 75%,transparent),linear-gradient(90deg,#4f46e5 0%,#2563eb 55%,#10b981 100%);' +
            'background-size:36px 36px;animation:eduProgStripe 1s linear infinite;}' +
            '.edu-upd-prog-bar.is-done{background:#16a34a;background-image:none;animation:none;}' +
            '.edu-upd-prog-bar.is-error{background:#dc2626;background-image:none;animation:none;}' +
            '.edu-upd-prog-bar.is-rollback{background-image:linear-gradient(45deg,rgba(255,255,255,.22) 25%,transparent 25%,transparent 50%,rgba(255,255,255,.22) 50%,rgba(255,255,255,.22) 75%,transparent 75%,transparent),linear-gradient(90deg,#d97706 0%,#f59e0b 100%);}' +
            '.edu-upd-live-box{background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:10px 12px;}' +
            '.edu-upd-live-box.is-rollback{background:#fffbeb;border-color:#fde68a;}' +
            '.edu-upd-live-box.is-done{background:#f0fdf4;border-color:#bbf7d0;}' +
            '.edu-upd-live-box.is-error{background:#fef2f2;border-color:#fecaca;}' +
            '.edu-upd-step-list{list-style:none;margin:0;padding:6px;max-height:245px;overflow-y:auto;border:1px solid #e5e7eb;border-radius:12px;}' +
            '.edu-upd-step-item{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:6px 8px;border-radius:8px;font-size:12px;transition:background .2s ease;}' +
            '.edu-upd-step-item.is-active{background:#eff6ff;font-weight:700;color:#1d4ed8;}' +
            '.edu-upd-step-item.is-done{color:#334155;}' +
            '.edu-upd-step-item.is-pending{color:#94a3b8;}' +
            '.edu-upd-step-item.is-error{background:#fef2f2;color:#b91c1c;font-weight:700;}' +
            '.edu-upd-step-detail{font-size:11px;color:#64748b;max-width:44%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-align:right;}' +
            '.edu-upd-step-item.is-active .edu-upd-step-detail{color:#2563eb;font-weight:600;}' +
            '.edu-upd-step-item.is-error .edu-upd-step-detail{color:#dc2626;}';
        document.head.appendChild(st);
    }

    const DEFAULT_UPDATE_STEPS = [
        { id: 1, label: 'ตรวจสอบความพร้อมของเซิร์ฟเวอร์', status: 'active', detail: 'กำลังเริ่มต้น...' },
        { id: 2, label: 'ตรวจสอบเวอร์ชันล่าสุดจาก GitHub', status: 'pending', detail: '' },
        { id: 3, label: 'ดาวน์โหลดแพ็กเกจอัปเดตจาก GitHub', status: 'pending', detail: '' },
        { id: 4, label: 'แตกไฟล์และเปรียบเทียบไฟล์ที่เปลี่ยน', status: 'pending', detail: '' },
        { id: 5, label: 'สำรองไฟล์เดิมอัตโนมัติ (Rollback Snapshot)', status: 'pending', detail: '' },
        { id: 6, label: 'ติดตั้งไฟล์อัปเดตลงเซิร์ฟเวอร์', status: 'pending', detail: '' },
        { id: 7, label: 'ล้างแคช ซิงค์ฐานข้อมูล และอัปเดตเวอร์ชัน', status: 'pending', detail: '' }
    ];

    const DEFAULT_ROLLBACK_STEPS = [
        { id: 1, label: 'ตรวจสอบไฟล์สำรอง Snapshot', status: 'active', detail: 'กำลังเริ่มต้น...' },
        { id: 2, label: 'อ่านรายการไฟล์เดิมจาก Manifest', status: 'pending', detail: '' },
        { id: 3, label: 'กู้คืนไฟล์เดิมกลับเข้าสู่ระบบ', status: 'pending', detail: '' },
        { id: 4, label: 'ลบไฟล์ที่ถูกเพิ่มใหม่ในรอบนั้น', status: 'pending', detail: '' },
        { id: 5, label: 'ล้างแคช คืนค่าเลขเวอร์ชัน และบันทึกประวัติ', status: 'pending', detail: '' }
    ];

    function formatElapsed(sec) {
        const s = Math.max(0, Math.floor(sec));
        const m = Math.floor(s / 60);
        const r = s % 60;
        return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
    }

    function renderStepListHtml(steps) {
        return (steps || []).map(function (st) {
            const state = st.status || 'pending';
            let iconHtml = '<i class="far fa-circle text-gray-300 text-xs"></i>';
            if (state === 'done') {
                iconHtml = '<i class="fas fa-circle-check text-emerald-500 text-xs"></i>';
            } else if (state === 'active') {
                iconHtml = '<i class="fas fa-spinner fa-spin text-indigo-600 text-xs"></i>';
            } else if (state === 'error') {
                iconHtml = '<i class="fas fa-circle-xmark text-red-500 text-xs"></i>';
            }
            return '<li class="edu-upd-step-item is-' + esc(state) + '">' +
                '<div style="display:flex;align-items:center;gap:8px;min-width:0;">' +
                    '<span style="width:16px;display:inline-flex;justify-content:center;flex-shrink:0;">' + iconHtml + '</span>' +
                    '<span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + esc(st.id + '. ' + (st.label || '')) + '</span>' +
                '</div>' +
                (st.detail ? '<span class="edu-upd-step-detail" title="' + esc(st.detail) + '">' + esc(st.detail) + '</span>' : '') +
            '</li>';
        }).join('');
    }

    function buildProgressModalHtml(mode, initialSteps) {
        const isRollback = mode === 'rollback';
        const total = initialSteps.length;
        return '<div class="edu-upd-prog-wrap">' +
            '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">' +
                '<span id="eduUpdStepBadge" style="padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;background:' + (isRollback ? '#fef3c7;color:#92400e' : '#e0e7ff;color:#3730a3') + ';">' +
                    'ขั้นตอนที่ 1 / ' + total +
                '</span>' +
                '<div style="display:flex;align-items:center;gap:10px;">' +
                    '<span id="eduUpdElapsed" style="font-size:11px;color:#64748b;font-family:monospace;"><i class="fas fa-stopwatch mr-1"></i>00:00</span>' +
                    '<span id="eduUpdPctText" style="font-size:18px;font-weight:800;font-family:monospace;color:' + (isRollback ? '#b45309' : '#4f46e5') + ';">2%</span>' +
                '</div>' +
            '</div>' +
            '<div class="edu-upd-prog-track" style="margin-bottom:12px;">' +
                '<div id="eduUpdProgBar" class="edu-upd-prog-bar ' + (isRollback ? 'is-rollback' : '') + '" style="width:2%;"></div>' +
            '</div>' +
            '<div id="eduUpdLiveBox" class="edu-upd-live-box ' + (isRollback ? 'is-rollback' : '') + '" style="margin-bottom:12px;">' +
                '<div id="eduUpdLiveTitle" style="font-weight:700;color:#0f172a;display:flex;align-items:center;gap:8px;font-size:13px;">' +
                    '<i class="fas fa-spinner fa-spin ' + (isRollback ? 'text-amber-600' : 'text-indigo-600') + '"></i>' +
                    '<span>กำลังเชื่อมต่อเซิร์ฟเวอร์...</span>' +
                '</div>' +
                '<div id="eduUpdLiveDetail" style="color:#64748b;font-size:11px;font-family:monospace;margin-top:4px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">กำลังเตรียมคำสั่งทำงาน กรุณารอสักครู่</div>' +
            '</div>' +
            '<ul id="eduUpdStepList" class="edu-upd-step-list">' +
                renderStepListHtml(initialSteps) +
            '</ul>' +
            '<div style="color:#94a3b8;text-align:center;margin-top:10px;font-size:11px;">' +
                '<i class="fas fa-shield-halved mr-1"></i>กรุณาอย่าปิดหรือรีเฟรชหน้าต่างนี้จนกว่าจะครบ 100%' +
            '</div>' +
        '</div>';
    }

    function applyProgressToDom(prog, mode) {
        if (!prog) return;
        const pct = Math.max(0, Math.min(100, Number(prog.percent || 0)));
        const stepIdx = Number(prog.step_index || 1);
        const totalSteps = Number(prog.total_steps || (mode === 'rollback' ? 5 : 7));
        const state = prog.state || 'running';
        const isRollback = mode === 'rollback';

        const pctEl = document.getElementById('eduUpdPctText');
        const barEl = document.getElementById('eduUpdProgBar');
        const badgeEl = document.getElementById('eduUpdStepBadge');
        const boxEl = document.getElementById('eduUpdLiveBox');
        const titleEl = document.getElementById('eduUpdLiveTitle');
        const detailEl = document.getElementById('eduUpdLiveDetail');
        const listEl = document.getElementById('eduUpdStepList');

        if (pctEl) pctEl.textContent = Math.round(pct) + '%';
        if (barEl) {
            barEl.style.width = pct + '%';
            barEl.classList.toggle('is-done', state === 'done');
            barEl.classList.toggle('is-error', state === 'error');
        }
        if (badgeEl) {
            if (state === 'done') {
                badgeEl.style.cssText = 'padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#16a34a;color:#fff;';
                badgeEl.innerHTML = '<i class="fas fa-check mr-1"></i>เสร็จสมบูรณ์ (' + totalSteps + '/' + totalSteps + ')';
            } else if (state === 'error') {
                badgeEl.style.cssText = 'padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#dc2626;color:#fff;';
                badgeEl.innerHTML = '<i class="fas fa-triangle-exclamation mr-1"></i>พบข้อผิดพลาดที่ขั้นตอน ' + stepIdx + '/' + totalSteps;
            } else {
                badgeEl.textContent = 'ขั้นตอนที่ ' + stepIdx + ' / ' + totalSteps;
            }
        }
        if (boxEl) {
            boxEl.classList.toggle('is-done', state === 'done');
            boxEl.classList.toggle('is-error', state === 'error');
        }
        if (titleEl) {
            let lead = '<i class="fas fa-spinner fa-spin ' + (isRollback ? 'text-amber-600' : 'text-indigo-600') + '"></i>';
            if (state === 'done') lead = '<i class="fas fa-circle-check text-emerald-600"></i>';
            else if (state === 'error') lead = '<i class="fas fa-circle-xmark text-red-600"></i>';
            titleEl.innerHTML = lead + '<span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + esc(prog.step_title || 'กำลังดำเนินการ...') + '</span>';
        }
        if (detailEl) {
            const dText = prog.detail || '';
            detailEl.textContent = dText;
            detailEl.title = dText;
            detailEl.style.display = dText ? '' : 'none';
        }
        if (listEl && Array.isArray(prog.steps) && prog.steps.length > 0) {
            listEl.innerHTML = renderStepListHtml(prog.steps);
        }
    }

    async function runWithProgress(opts) {
        injectStyles();
        const mode = (opts && opts.mode === 'rollback') ? 'rollback' : 'update';
        const endpoint = (opts && opts.endpoint) || (mode === 'rollback' ? 'update-rollback' : 'update-apply');
        const payload = Object.assign({}, (opts && opts.payload) || {});
        const title = (opts && opts.title) || (mode === 'rollback' ? 'กำลังย้อนกลับระบบ...' : 'กำลังอัปเดตระบบ...');
        const jobId = (mode === 'rollback' ? 'rb_' : 'upd_') + Date.now() + '_' + Math.random().toString(36).slice(2, 8);
        payload.job_id = jobId;

        const baseSteps = (mode === 'rollback' ? DEFAULT_ROLLBACK_STEPS : DEFAULT_UPDATE_STEPS).map(function (s) {
            return Object.assign({}, s);
        });

        let stopped = false;
        let pollHandle = null;
        let elapsedHandle = null;
        const startedAt = Date.now();
        let lastServerProgress = null;

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                width: 'min(560px, 95vw)',
                html: buildProgressModalHtml(mode, baseSteps),
                showConfirmButton: false,
                allowOutsideClick: false,
                allowEscapeKey: false
            });
        }

        elapsedHandle = setInterval(function () {
            const el = document.getElementById('eduUpdElapsed');
            if (el) {
                el.innerHTML = '<i class="fas fa-stopwatch mr-1"></i>' + formatElapsed((Date.now() - startedAt) / 1000);
            }
        }, 500);

        async function pollOnce() {
            if (stopped) return;
            try {
                const r = await fetch(getBaseUrl() + '/settings/update-progress?job_id=' + encodeURIComponent(jobId) + '&_t=' + Date.now(), {
                    cache: 'no-store'
                });
                if (r.ok) {
                    const pJson = await r.json();
                    if (!stopped && pJson && pJson.status && pJson.progress) {
                        lastServerProgress = pJson.progress;
                        applyProgressToDom(pJson.progress, mode);
                    }
                }
            } catch (e) {
                // ignore transient polling errors while server swaps files
            }
            if (!stopped) {
                pollHandle = setTimeout(pollOnce, 350);
            }
        }
        pollHandle = setTimeout(pollOnce, 220);

        try {
            const fd = new FormData();
            Object.keys(payload).forEach(function (k) {
                if (payload[k] !== undefined && payload[k] !== null) {
                    fd.append(k, payload[k]);
                }
            });
            fd.append('csrf_token', getCsrf());
            const resp = await fetch(getBaseUrl() + '/settings/' + endpoint, {
                method: 'POST',
                headers: { 'X-CSRF-Token': getCsrf() },
                body: fd
            });
            const json = await resp.json();

            stopped = true;
            if (pollHandle) clearTimeout(pollHandle);
            if (elapsedHandle) clearInterval(elapsedHandle);

            if (json && json.status && typeof Swal !== 'undefined') {
                const doneSteps = ((lastServerProgress && Array.isArray(lastServerProgress.steps)) ? lastServerProgress.steps : baseSteps).map(function (s) {
                    return Object.assign({}, s, { status: 'done', detail: s.detail || 'เสร็จสิ้น' });
                });
                applyProgressToDom({
                    state: 'done',
                    percent: 100,
                    step_index: doneSteps.length,
                    total_steps: doneSteps.length,
                    step_title: mode === 'rollback' ? 'ย้อนกลับระบบเสร็จสมบูรณ์!' : 'อัปเดตระบบเสร็จสมบูรณ์แล้ว!',
                    detail: json.message || 'พร้อมใช้งานเวอร์ชันใหม่แล้ว',
                    steps: doneSteps
                }, mode);
                await new Promise(function (resolve) { setTimeout(resolve, 550); });
            }
            return json;
        } catch (err) {
            stopped = true;
            if (pollHandle) clearTimeout(pollHandle);
            if (elapsedHandle) clearInterval(elapsedHandle);
            throw err;
        }
    }

    window.EduSyncUpdateProgressUI = {
        runWithProgress: runWithProgress
    };

    function updateFooterPill(data) {
        const pill = document.getElementById('footerUpdatePill');
        if (!pill) return;
        if (!data || !data.has_update || !data.remote || !data.remote.short_sha) {
            pill.classList.add('hidden');
            return;
        }
        pill.innerHTML = '<span class="edu-upd-dot mr-1.5"></span>มีอัปเดตใหม่ (v' + esc(data.remote.next_version || data.remote.short_sha) + ')';
        pill.classList.remove('hidden');
        pill.onclick = function () {
            clearSnooze();
            showUpdateCard(data, true);
        };
    }

    function removeUpdateCard() {
        const el = document.getElementById('eduSyncAdminUpdateCard');
        if (el) el.remove();
        cardShownSha = '';
    }

    function buildBannerThaiBodyHtml(data) {
        const ts = data && data.thai_summary;
        const remote = (data && data.remote) || {};
        if (!ts || !Array.isArray(ts.commit_items) || ts.commit_items.length === 0) {
            return '<div class="rounded-xl bg-gray-50 border border-gray-200 px-3 py-2 mb-3 text-xs">' +
                '<div class="font-bold text-gray-800 truncate" title="' + esc(remote.message || '') + '">' + esc(remote.message || 'มีการอัปเดตโค้ดใหม่บน GitHub') + '</div>' +
                '<div class="text-gray-500 mt-1 text-[11px]">' +
                    '<i class="far fa-user mr-1"></i>' + esc(remote.author || 'GitHub') +
                    (remote.date_local ? ' &bull; <i class="far fa-clock mr-1"></i>' + esc(remote.date_local) : '') +
                '</div>' +
            '</div>';
        }

        const modBadges = (ts.modules || []).slice(0, 4).map(function (m) {
            return '<span class="px-2 py-0.5 rounded-full bg-white text-gray-700 border border-gray-200 text-[10px] font-bold">' +
                '<i class="fas ' + esc(m.icon || 'fa-check') + ' text-indigo-500 mr-1"></i>' + esc(m.module) +
            '</span>';
        }).join(' ');
        const moreMods = (ts.modules && ts.modules.length > 4)
            ? ' <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 border border-gray-200 text-[10px]">+' + (ts.modules.length - 4) + ' โมดูล</span>'
            : '';

        const bulletLines = [];
        ts.commit_items.forEach(function (it) {
            if (Array.isArray(it.bullets) && it.bullets.length > 0) {
                it.bullets.forEach(function (b) {
                    if (bulletLines.length < 4) {
                        bulletLines.push('<li class="mb-1"><span class="px-1.5 py-0.5 rounded text-[9px] font-bold mr-1 ' + esc(it.badge_class || 'bg-indigo-50 text-indigo-700') + '">' + esc(it.type_th || 'อัปเดต') + '</span>' + esc(b) + '</li>');
                    }
                });
            } else if (bulletLines.length < 4) {
                bulletLines.push('<li class="mb-1"><span class="px-1.5 py-0.5 rounded text-[9px] font-bold mr-1 ' + esc(it.badge_class || 'bg-indigo-50 text-indigo-700') + '">' + esc(it.type_th || 'อัปเดต') + '</span>' + esc(it.title_th || it.raw_subject || '-') + '</li>');
            }
        });

        return '<div class="rounded-xl bg-gray-50 border border-gray-200 px-3 py-2 mb-3 text-xs">' +
            (modBadges ? '<div class="flex flex-wrap gap-1 mb-1.5">' + modBadges + moreMods + '</div>' : '') +
            '<ul class="text-gray-700 text-[11px] leading-relaxed max-h-28 overflow-y-auto mb-1">' + bulletLines.join('') + '</ul>' +
            '<div class="text-gray-400 pt-1 border-t border-gray-200 flex items-center justify-between gap-2 text-[10px]">' +
                '<span><i class="fas fa-file-code mr-1"></i>' + (ts.active_files || 0) + ' ไฟล์ที่จะอัปเดต</span>' +
                '<span><i class="far fa-clock mr-1"></i>' + esc(remote.date_local || '') + '</span>' +
            '</div>' +
        '</div>';
    }

    function buildModalThaiDetailHtml(ts) {
        if (!ts) return '';
        const items = Array.isArray(ts.commit_items) ? ts.commit_items : [];
        const mods = Array.isArray(ts.modules) ? ts.modules : [];
        let html = '';

        if (items.length > 0) {
            html += '<div class="mb-3"><div class="font-bold text-gray-800 text-xs mb-1.5"><i class="fas fa-list-ul text-indigo-600 mr-1"></i>รายการที่แก้ไขและปรับปรุง (' + items.length + ' รายการ)</div>';
            items.forEach(function (it) {
                const bulletsHtml = (Array.isArray(it.bullets) && it.bullets.length > 0)
                    ? '<ul class="list-disc pl-5 mt-1 text-gray-600 text-xs">' + it.bullets.map(function (b) { return '<li>' + esc(b) + '</li>'; }).join('') + '</ul>'
                    : '';
                html += '<div class="border border-gray-200 rounded-xl p-2.5 mb-2 bg-gray-50">' +
                    '<div class="flex items-center justify-between gap-1 flex-wrap mb-1">' +
                        '<div class="flex items-center gap-1.5 flex-wrap">' +
                            '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold ' + esc(it.badge_class || 'bg-indigo-50 text-indigo-700') + '">' + esc(it.type_th || 'อัปเดต') + '</span>' +
                            '<code class="text-indigo-700 font-bold text-[11px]">' + esc(it.short_sha || '') + '</code>' +
                        '</div>' +
                        (it.date ? '<span class="text-gray-400 text-[10px]">' + esc(it.date) + '</span>' : '') +
                    '</div>' +
                    '<div class="font-bold text-gray-900 text-xs">' + esc(it.title_th || it.raw_subject || '-') + '</div>' +
                    bulletsHtml +
                '</div>';
            });
            html += '</div>';
        }

        if (mods.length > 0) {
            html += '<div><div class="font-bold text-gray-800 text-xs mb-1.5"><i class="fas fa-cubes text-emerald-600 mr-1"></i>ส่วนของระบบที่ได้รับผลกระทบ (' + mods.length + ' โมดูล &bull; ' + (ts.active_files || 0) + ' ไฟล์)</div>';
            mods.forEach(function (m) {
                html += '<div class="border border-gray-200 rounded-xl p-2 mb-1.5 bg-white flex items-center justify-between gap-2 text-xs">' +
                    '<span class="font-bold text-gray-800"><i class="fas ' + esc(m.icon || 'fa-folder-open') + ' text-indigo-600 mr-1.5"></i>' + esc(m.module) + '</span>' +
                    '<span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-[10px]">' + esc(m.summary_th || '') + '</span>' +
                '</div>';
            });
            html += '</div>';
        }
        return html;
    }

    function showUpdateCard(data, forceOpen) {
        if (!data || !data.has_update || !data.remote) return;
        const remote = data.remote;
        const cur = data.current || {};
        const sha = remote.sha || remote.short_sha || '';

        if (!forceOpen) {
            if (isSnoozedForSha(sha)) return;
            if (cardShownSha === sha && document.getElementById('eduSyncAdminUpdateCard')) return;
        }

        injectStyles();
        removeUpdateCard();
        cardShownSha = sha;

        const curVer = cur.site_version ? ('v' + cur.site_version) : (cur.short_sha ? ('v' + cur.short_sha) : 'ปัจจุบัน');
        const nextVer = 'v' + (remote.next_version || remote.short_sha || 'ใหม่');
        const aheadBadge = (data.ahead_by && data.ahead_by > 0)
            ? '<span class="ml-1.5 px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">+' + data.ahead_by + ' รายการ</span>'
            : '<span class="ml-1.5 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold">อัปเดตใหม่</span>';

        const card = document.createElement('div');
        card.id = 'eduSyncAdminUpdateCard';
        card.setAttribute('role', 'dialog');
        card.setAttribute('aria-label', 'แจ้งเตือนอัปเดตระบบ');
        card.innerHTML =
            '<div class="flex items-start justify-between gap-2 mb-2.5">' +
                '<div class="flex items-center gap-2.5">' +
                    '<div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0 border border-indigo-100">' +
                        '<i class="fas fa-cloud-arrow-down text-base"></i>' +
                    '</div>' +
                    '<div>' +
                        '<div class="font-black text-xs text-gray-900 flex items-center flex-wrap">มีอัปเดตระบบใหม่บน GitHub' + aheadBadge + '</div>' +
                        '<div class="text-gray-500 text-[11px] font-mono mt-0.5">' +
                            '<code>' + esc(curVer) + '</code> &rarr; <code class="text-emerald-600 font-bold">' + esc(nextVer) + '</code> (' + esc(data.branch || 'main') + ')' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<button type="button" id="btnCloseAdminUpdCard" class="w-7 h-7 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center transition-colors" aria-label="ปิด">' +
                    '<i class="fas fa-times text-xs"></i>' +
                '</button>' +
            '</div>' +
            buildBannerThaiBodyHtml(data) +
            '<div class="flex items-center justify-between gap-2 flex-wrap">' +
                '<a href="' + esc(getBaseUrl()) + '/settings?tab=updates" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">' +
                    '<i class="fas fa-list-ul mr-1"></i>ดูรายละเอียดทั้งหมด' +
                '</a>' +
                '<div class="flex items-center gap-2">' +
                    '<button type="button" id="btnSnoozeAdminUpd" class="px-3 py-1.5 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 text-xs font-bold transition-colors">' +
                        '<i class="far fa-clock mr-1"></i>รอก่อน' +
                    '</button>' +
                    '<button type="button" id="btnNowAdminUpd" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-colors">' +
                        '<i class="fas fa-rocket mr-1"></i>อัปเดตเลย' +
                    '</button>' +
                '</div>' +
            '</div>';

        document.body.appendChild(card);

        const snoozeHandler = function () {
            setSnoozeForSha(sha);
            removeUpdateCard();
        };
        const btnClose = document.getElementById('btnCloseAdminUpdCard');
        const btnSnooze = document.getElementById('btnSnoozeAdminUpd');
        const btnNow = document.getElementById('btnNowAdminUpd');
        if (btnClose) btnClose.addEventListener('click', snoozeHandler);
        if (btnSnooze) btnSnooze.addEventListener('click', snoozeHandler);
        if (btnNow) btnNow.addEventListener('click', function () {
            runQuickUpdateFromBanner(data);
        });
    }

    async function runQuickUpdateFromBanner(data) {
        if (isUpdating) return;
        const remote = (data && data.remote) || {};
        const targetRef = (data && data.branch) || 'main';
        const nextVer = 'v' + (remote.next_version || remote.short_sha || targetRef);

        let okConfirm = false;
        if (typeof Swal !== 'undefined') {
            const ts = data && data.thai_summary;
            const detailHtml = ts
                ? buildModalThaiDetailHtml(ts)
                : '<div class="border border-gray-200 rounded-xl p-3 bg-gray-50 text-xs">' + esc(remote.message || '-') + '</div>';
            const c = await Swal.fire({
                icon: 'info',
                title: 'อัปเดตระบบเป็น ' + nextVer + ' เลยหรือไม่?',
                width: 'min(660px, 95vw)',
                html: '<div class="text-left">' +
                    '<div class="flex items-center justify-between flex-wrap gap-2 p-3 rounded-xl bg-indigo-50 border border-indigo-200 mb-3 text-xs">' +
                        '<div><strong>เป้าหมาย:</strong> <code>' + esc(targetRef) + '</code> &rarr; เวอร์ชัน <code class="font-bold text-indigo-700">' + esc(nextVer) + '</code></div>' +
                        (ts && ts.headline ? '<span class="px-2 py-0.5 rounded-full bg-indigo-600 text-white font-bold">' + esc(ts.headline) + '</span>' : '') +
                    '</div>' +
                    '<div style="max-height: 340px; overflow-y: auto; padding-right: 4px;">' + detailHtml + '</div>' +
                    '<div class="mt-3 pt-2 border-t border-gray-100 text-xs text-emerald-700">' +
                        '<i class="fas fa-shield-halved mr-1"></i>ระบบจะสำรองไฟล์เดิมอัตโนมัติ (Rollback ได้) และไม่เขียนทับไฟล์ตั้งค่าหรือไฟล์อัปโหลด' +
                    '</div>' +
                '</div>',
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-rocket mr-1"></i>ยืนยัน อัปเดตเลย',
                cancelButtonText: 'รอก่อน',
                confirmButtonColor: '#16a34a'
            });
            okConfirm = c.isConfirmed;
        } else {
            okConfirm = confirm('ยืนยันอัปเดตระบบเป็น ' + nextVer + ' ตอนนี้?');
        }
        if (!okConfirm) return;

        isUpdating = true;
        removeUpdateCard();

        try {
            const json = await runWithProgress({
                mode: 'update',
                endpoint: 'update-apply',
                payload: { ref: targetRef },
                title: 'กำลังอัปเดตระบบเป็น ' + nextVer
            });

            if (json && json.status) {
                clearSnooze();
                const appliedVer = 'v' + (json.site_version || json.to_short || '');
                const footerVer = document.getElementById('footerVersionBadge');
                if (footerVer) footerVer.textContent = appliedVer;

                if (typeof Swal !== 'undefined') {
                    await Swal.fire({
                        icon: 'success',
                        title: 'อัปเดตระบบสำเร็จ!',
                        html: '<div class="text-xs sm:text-sm text-left leading-relaxed">' +
                            '<strong>เวอร์ชันใหม่:</strong> <code>' + esc(appliedVer) + '</code><br>' +
                            '<strong>อัปเดต:</strong> ' + (json.updated_count || 0) + ' ไฟล์ &bull; <strong>เพิ่มใหม่:</strong> ' + (json.added_count || 0) + ' ไฟล์<br>' +
                            '<strong>จุดสำรอง Rollback:</strong> <code>' + esc(json.snapshot_id || '-') + '</code>' +
                            '</div>',
                        confirmButtonText: 'รีเฟรชหน้าเว็บ',
                        confirmButtonColor: '#16a34a'
                    });
                    window.location.reload();
                } else {
                    alert(json.message);
                    window.location.reload();
                }
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'อัปเดตไม่สำเร็จ',
                        text: (json && json.message) || 'กรุณาตรวจสอบรายละเอียดในหน้าตั้งค่าระบบ > อัปเดตระบบ',
                        confirmButtonText: 'ไปหน้าอัปเดตระบบ'
                    }).then(function (r) {
                        if (r.isConfirmed) {
                            window.location.href = getBaseUrl() + '/settings?tab=updates';
                        }
                    });
                } else {
                    alert((json && json.message) || 'อัปเดตไม่สำเร็จ');
                }
            }
        } catch (err) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: err.message || 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้' });
            }
        } finally {
            isUpdating = false;
        }
    }

    async function pollForUpdate() {
        if (isUpdating || document.hidden) return;
        try {
            const resp = await fetch(getBaseUrl() + '/settings/update-notify?_t=' + Date.now(), {
                cache: 'no-store'
            });
            if (!resp.ok) return;
            const json = await resp.json();
            if (!json || !json.status) return;

            const nextInterval = (json.configured === false) ? POLL_IDLE_MS : POLL_MS;
            if (nextInterval !== currentPollInterval) {
                currentPollInterval = nextInterval;
                if (pollTimer) {
                    clearInterval(pollTimer);
                    pollTimer = setInterval(pollForUpdate, currentPollInterval);
                }
            }

            updateFooterPill(json);
            if (json.has_update) {
                showUpdateCard(json, false);
                const rSha = (json.remote && json.remote.sha) || '';
                if (isOnUpdateTab() && rSha && autoSyncedTabSha !== rSha && typeof window.checkSystemUpdates === 'function') {
                    autoSyncedTabSha = rSha;
                    window.checkSystemUpdates();
                }
            } else {
                removeUpdateCard();
            }
        } catch (e) {
            // silent background check
        }
    }

    function startPolling(immediate) {
        if (pollTimer) clearInterval(pollTimer);
        if (immediate) {
            pollForUpdate();
        } else {
            setTimeout(pollForUpdate, 800);
        }
        pollTimer = setInterval(pollForUpdate, currentPollInterval);
    }

    function stopPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            stopPolling();
        } else {
            startPolling(true);
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { startPolling(false); });
    } else {
        startPolling(false);
    }
})();
