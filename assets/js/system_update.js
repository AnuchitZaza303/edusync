/**
 * ============================================
 * EduSync - System Updater UI Controller (Settings Tab: อัปเดตระบบ)
 * ============================================
 */
(function () {
    'use strict';

    let lastCheckData = null;

    function getBaseUrl() {
        const meta = document.querySelector('meta[name="base-url"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function getCsrf() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function escapeUpdHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function toast(icon, title, text) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: icon,
                title: title,
                text: text || '',
                confirmButtonText: 'ตกลง',
                confirmButtonColor: '#2563eb'
            });
        } else {
            alert((title ? title + '\n' : '') + (text || ''));
        }
    }

    async function postEndpoint(endpoint, dataObj) {
        const fd = new FormData();
        Object.keys(dataObj || {}).forEach(function (k) {
            if (dataObj[k] !== undefined && dataObj[k] !== null) {
                fd.append(k, dataObj[k]);
            }
        });
        fd.append('csrf_token', getCsrf());
        const resp = await fetch(getBaseUrl() + '/settings/' + endpoint, {
            method: 'POST',
            headers: { 'X-CSRF-Token': getCsrf() },
            body: fd
        });
        return resp.json();
    }

    window.switchSystemUpdateView = function (view) {
        const isGithub = view === 'github';
        const vCheck = document.getElementById('updViewCheck');
        const vGithub = document.getElementById('updViewGithub');
        const bCheck = document.getElementById('btnUpdViewCheck');
        const bGithub = document.getElementById('btnUpdViewGithub');

        if (vCheck) vCheck.classList.toggle('hidden', isGithub);
        if (vGithub) vGithub.classList.toggle('hidden', !isGithub);

        if (bCheck) {
            bCheck.className = 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all ' +
                (!isGithub ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900');
        }
        if (bGithub) {
            bGithub.className = 'inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all ' +
                (isGithub ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900');
        }

        try {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', 'updates');
            if (isGithub) {
                url.searchParams.set('sub', 'github');
            } else {
                url.searchParams.delete('sub');
            }
            window.history.replaceState({}, '', url.toString());
        } catch (e) {
            // ignore
        }
    };

    window.switchUpdHistoryTab = function (tab) {
        const isHist = tab === 'history';
        const snapBox = document.getElementById('subtab-snapshots');
        const histBox = document.getElementById('subtab-history');
        const snapBtn = document.getElementById('subtab-snapshots-btn');
        const histBtn = document.getElementById('subtab-history-btn');

        if (snapBox) snapBox.classList.toggle('hidden', isHist);
        if (histBox) histBox.classList.toggle('hidden', !isHist);
        if (snapBtn) {
            snapBtn.className = 'px-3 py-1 rounded-lg text-xs font-bold transition-all ' +
                (!isHist ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:text-gray-900');
        }
        if (histBtn) {
            histBtn.className = 'px-3 py-1 rounded-lg text-xs font-bold transition-all ' +
                (isHist ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:text-gray-900');
        }
    };

    window.openGithubTokenGuide = function () {
        const repo = (document.getElementById('updCfgRepo') || {}).value || ((window.SYSTEM_UPDATE_INIT && window.SYSTEM_UPDATE_INIT.repo) || 'AnuchitZaza303/edusync');
        if (typeof Swal === 'undefined') return;
        Swal.fire({
            title: '<span class="text-base font-black text-gray-900"><i class="fas fa-key text-amber-500 mr-2"></i>วิธีสร้าง GitHub Token แบบ Read-only</span>',
            width: 'min(640px, 95vw)',
            html:
                '<div class="text-left text-xs sm:text-sm space-y-3 text-gray-700 leading-relaxed">' +
                    '<ol class="list-decimal pl-5 space-y-2">' +
                        '<li>เข้า GitHub ไปที่ <strong>Settings &rarr; Developer settings &rarr; Personal access tokens &rarr; Fine-grained tokens</strong> แล้วกด <strong>Generate new token</strong></li>' +
                        '<li>ตั้งชื่อ Token (เช่น <code class="px-1.5 py-0.5 bg-gray-100 rounded">edusync-updater</code>) และเลือกวันหมดอายุ</li>' +
                        '<li>ในหัวข้อ <strong>Repository access</strong> เลือก <strong>Only select repositories</strong> &rarr; เลือกเฉพาะ <code class="px-1.5 py-0.5 bg-indigo-50 text-indigo-700 rounded">' + escapeUpdHtml(repo) + '</code></li>' +
                        '<li>ในหัวข้อ <strong>Permissions &rarr; Repository permissions</strong> เปิดเฉพาะ <strong>Contents: Read-only</strong> (ไม่ต้องเปิดสิทธิ์เขียนหรือลบ)</li>' +
                        '<li>กด <strong>Generate token</strong> แล้วคัดลอกรหัส (<code class="px-1.5 py-0.5 bg-gray-100 rounded">github_pat_...</code>) มาวางในช่อง Token แล้วกดบันทึก</li>' +
                    '</ol>' +
                    '<div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-blue-900 text-xs">' +
                        '<i class="fas fa-circle-info mr-1"></i><strong>หมายเหตุ:</strong> หาก Repository เป็น <strong>Public</strong> ไม่จำเป็นต้องใส่ Token ก็สามารถอัปเดตได้ทันที แต่การใส่ Token จะช่วยเพิ่มโควตา GitHub API จาก 60 เป็น 5,000 ครั้ง/ชั่วโมง' +
                    '</div>' +
                '</div>',
            confirmButtonText: 'เข้าใจแล้ว',
            confirmButtonColor: '#4f46e5'
        });
    };

    function renderSnapshots(snapshots) {
        const box = document.getElementById('updSnapshotsList');
        const badge = document.getElementById('updSnapshotCountBadge');
        if (!box) return;
        const list = Array.isArray(snapshots) ? snapshots : [];
        if (badge) badge.textContent = list.length + ' Snapshots';

        if (list.length === 0) {
            box.innerHTML =
                '<div class="text-center text-gray-400 py-10 text-sm">' +
                    '<i class="fas fa-box-archive text-3xl mb-2 opacity-50 block"></i>' +
                    '<div class="font-bold text-gray-600">ยังไม่มีจุดสำรอง Snapshot</div>' +
                    '<div class="text-xs mt-1">ระบบจะสร้าง Snapshot อัตโนมัติทุกครั้งที่กดอัปเดต</div>' +
                '</div>';
            return;
        }

        box.innerHTML = list.map(function (s) {
            const fromTo = (s.from_short ? escapeUpdHtml(s.from_short) : 'initial') + ' &rarr; ' + escapeUpdHtml(s.to_short || '-');
            return '<div class="border border-gray-200 rounded-xl p-3.5 mb-2.5 bg-gray-50/40 hover:bg-white transition-colors">' +
                '<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">' +
                    '<div class="min-w-0 flex-1">' +
                        '<div class="flex items-center gap-2 flex-wrap">' +
                            '<span class="px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-100 font-mono text-xs font-bold">' + fromTo + '</span>' +
                            '<span class="px-2 py-0.5 rounded-lg bg-white text-gray-600 border border-gray-200 text-[11px] font-semibold">' + escapeUpdHtml(s.size_label || '') + '</span>' +
                            '<span class="text-[11px] text-gray-500"><i class="far fa-clock mr-1"></i>' + escapeUpdHtml(s.created_at || '-') + '</span>' +
                        '</div>' +
                        '<div class="text-xs font-bold text-gray-800 truncate mt-1.5" title="' + escapeUpdHtml(s.to_message || s.snapshot_id) + '">' + escapeUpdHtml(s.to_message || s.snapshot_id) + '</div>' +
                        '<div class="text-[11px] text-gray-500 mt-0.5">' +
                            'แก้ไข ' + (s.overwritten_count || 0) + ' / เพิ่ม ' + (s.added_count || 0) + ' ไฟล์' +
                            (s.created_by ? ' &bull; โดย ' + escapeUpdHtml(s.created_by) : '') +
                        '</div>' +
                    '</div>' +
                    '<div class="flex items-center gap-2 flex-shrink-0">' +
                        '<button type="button" data-snap="' + escapeUpdHtml(s.snapshot_id) + '" data-label="' + escapeUpdHtml(s.from_short || 'ก่อนหน้า') + '" onclick="rollbackSystemSnapshot(this.dataset.snap, this.dataset.label)" class="px-3 py-1.5 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold inline-flex items-center gap-1.5 transition-colors">' +
                            '<i class="fas fa-rotate-left"></i> Rollback' +
                        '</button>' +
                        '<button type="button" data-snap="' + escapeUpdHtml(s.snapshot_id) + '" onclick="deleteSystemSnapshot(this.dataset.snap)" class="w-8 h-8 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-600 inline-flex items-center justify-center text-xs transition-colors" title="ลบ Snapshot นี้">' +
                            '<i class="fas fa-trash-alt"></i>' +
                        '</button>' +
                    '</div>' +
                '</div>' +
            '</div>';
        }).join('');
    }

    function renderHistory(history) {
        const box = document.getElementById('updHistoryList');
        if (!box) return;
        const list = Array.isArray(history) ? history : [];

        if (list.length === 0) {
            box.innerHTML =
                '<div class="text-center text-gray-400 py-10 text-sm">' +
                    '<i class="fas fa-book-open text-3xl mb-2 opacity-50 block"></i>' +
                    '<div class="font-bold text-gray-600">ยังไม่มีประวัติการอัปเดตหรือย้อนกลับ</div>' +
                '</div>';
            return;
        }

        box.innerHTML = list.map(function (h) {
            const isRollback = h.type === 'rollback';
            const statusOk = h.status === 'success';
            const typeBadge = isRollback
                ? '<span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold"><i class="fas fa-rotate-left mr-1"></i>Rollback</span>'
                : '<span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-bold"><i class="fas fa-cloud-arrow-down mr-1"></i>Update</span>';
            const stBadge = statusOk
                ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">สำเร็จ</span>'
                : '<span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 border border-red-200 text-[10px] font-bold">บางส่วน/มีข้อผิดพลาด</span>';
            const durSec = h.duration_ms ? (h.duration_ms / 1000).toFixed(2) + 's' : '';
            const detail = isRollback
                ? 'กู้คืน ' + (h.updated_count || 0) + ' ไฟล์, ลบ ' + (h.removed_count || 0) + ' ไฟล์'
                : 'อัปเดต ' + (h.updated_count || 0) + ' ไฟล์, เพิ่ม ' + (h.added_count || 0) + ' ไฟล์, ข้ามป้องกัน ' + (h.protected_count || 0);

            return '<div class="border border-gray-200 rounded-xl p-3 mb-2 bg-white">' +
                '<div class="flex items-center justify-between gap-2 flex-wrap mb-1">' +
                    '<div class="flex items-center gap-1.5 flex-wrap">' + typeBadge + stBadge +
                        '<code class="text-xs font-mono font-bold text-gray-700 ml-1">' + escapeUpdHtml(h.from_short || '?') + ' &rarr; ' + escapeUpdHtml(h.to_short || '?') + '</code>' +
                    '</div>' +
                    '<span class="text-[11px] text-gray-500">' + escapeUpdHtml(h.timestamp || '') + (durSec ? ' (' + durSec + ')' : '') + '</span>' +
                '</div>' +
                '<div class="text-xs font-semibold text-gray-800 truncate" title="' + escapeUpdHtml(h.commit_message || '') + '">' + escapeUpdHtml(h.commit_message || '-') + '</div>' +
                '<div class="text-[11px] text-gray-500 mt-1">' + detail + ' &bull; โดย ' + escapeUpdHtml(h.actor || 'Admin') + '</div>' +
            '</div>';
        }).join('');
    }

    function updateCurrentStateUI(cur) {
        if (!cur) return;
        const shaEl = document.getElementById('updCurSha');
        const brEl = document.getElementById('updCurBranch');
        const msgEl = document.getElementById('updCurMsg');
        const atEl = document.getElementById('updCurUpdatedAt');
        const byEl = document.getElementById('updCurUpdatedBy');
        if (shaEl) shaEl.textContent = cur.short_sha || 'ยังไม่เคยอัปเดตผ่านระบบ';
        if (brEl && cur.branch) brEl.textContent = cur.branch;
        if (msgEl) {
            msgEl.textContent = cur.commit_message || '-';
            msgEl.title = cur.commit_message || '';
        }
        if (atEl) atEl.textContent = cur.updated_at || '-';
        if (byEl) byEl.textContent = cur.updated_by || '-';
    }

    async function refreshOverview() {
        try {
            const resp = await fetch(getBaseUrl() + '/settings/update-status?_t=' + Date.now(), { cache: 'no-store' });
            const json = await resp.json();
            if (json && json.status && json.data) {
                updateCurrentStateUI(json.data.current);
                renderSnapshots(json.data.snapshots);
                renderHistory(json.data.history);
                const cfg = json.data.config || {};
                const repoLbl = document.getElementById('updHeaderRepoLabel');
                if (repoLbl && cfg.repo) repoLbl.textContent = cfg.repo;
                const dot = document.getElementById('updSubTabTokenDot');
                if (dot) {
                    dot.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold ' + (cfg.has_token ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800');
                    dot.textContent = cfg.has_token ? 'เชื่อมต่อแล้ว' : 'ยังไม่ใส่ Token';
                }
                const badge = document.getElementById('updTokenStatusBadge');
                if (badge) {
                    if (cfg.has_token) {
                        badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold border bg-emerald-50 text-emerald-700 border-emerald-200';
                        badge.innerHTML = '<i class="fas fa-lock"></i> Token: ' + escapeUpdHtml(cfg.token_masked) + ' (' + (cfg.token_source === 'env' ? '.env' : 'DB') + ')';
                    } else {
                        badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold border bg-amber-50 text-amber-800 border-amber-200';
                        badge.innerHTML = '<i class="fas fa-circle-exclamation"></i> ยังไม่ได้ใส่ Token (ใช้งาน Public Repo ได้ปกติ)';
                    }
                }
            }
        } catch (e) {
            // ignore
        }
    }

    function populateRefSelect(branch, tags, selectedRef) {
        const sel = document.getElementById('updTargetRefSelect');
        if (!sel) return;
        const opts = ['<option value="' + escapeUpdHtml(branch) + '">branch: ' + escapeUpdHtml(branch) + '</option>'];
        (tags || []).forEach(function (t) {
            opts.push('<option value="' + escapeUpdHtml(t.name) + '">tag: ' + escapeUpdHtml(t.name) + ' (' + escapeUpdHtml(t.short_sha) + ')</option>');
        });
        sel.innerHTML = opts.join('');
        if (selectedRef) sel.value = selectedRef;
    }

    function renderThaiSummaryHtml(thaiSummary, opts) {
        opts = opts || {};
        if (!thaiSummary) {
            return '<div class="text-gray-400 text-xs py-4 text-center">ยังไม่มีข้อมูลรายละเอียดการเปลี่ยนแปลง</div>';
        }
        const items = Array.isArray(thaiSummary.commit_items) ? thaiSummary.commit_items : [];
        const mods = Array.isArray(thaiSummary.modules) ? thaiSummary.modules : [];
        const compact = !!opts.compact;
        let html = '';

        if (items.length > 0) {
            html += '<div class="mb-3">' +
                '<div class="text-xs font-black text-gray-800 mb-2 flex items-center gap-1.5">' +
                    '<i class="fas fa-list-ul text-indigo-600"></i>' +
                    '<span>รายละเอียดการปรับปรุงและแก้ไข (' + items.length + ' รายการ)</span>' +
                '</div>';

            items.forEach(function (it) {
                const modPills = (it.modules_th || []).map(function (m) {
                    return '<span class="px-2 py-0.5 rounded-full bg-white text-gray-700 border border-gray-200 text-[10px] font-semibold">' + escapeUpdHtml(m) + '</span>';
                }).join(' ');
                const bulletsHtml = (Array.isArray(it.bullets) && it.bullets.length > 0)
                    ? '<ul class="list-disc pl-5 mt-1.5 text-gray-600 text-xs space-y-0.5">' +
                        it.bullets.map(function (b) { return '<li>' + escapeUpdHtml(b) + '</li>'; }).join('') +
                      '</ul>'
                    : '';

                html += '<div class="border border-gray-200 rounded-xl p-3 mb-2 bg-gray-50/70">' +
                    '<div class="flex items-center justify-between gap-2 flex-wrap mb-1">' +
                        '<div class="flex items-center gap-1.5 flex-wrap">' +
                            '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold ' + escapeUpdHtml(it.badge_class || 'bg-indigo-50 text-indigo-700') + '">' +
                                '<i class="fas ' + escapeUpdHtml(it.icon || 'fa-check') + ' mr-1"></i>' + escapeUpdHtml(it.type_th || 'อัปเดต') +
                            '</span>' +
                            '<code class="text-[11px] font-mono font-bold text-indigo-700">' + escapeUpdHtml(it.short_sha || '') + '</code>' +
                            modPills +
                        '</div>' +
                        (it.date ? '<span class="text-[10px] text-gray-400">' + escapeUpdHtml(it.date) + '</span>' : '') +
                    '</div>' +
                    '<div class="text-xs font-bold text-gray-900">' + escapeUpdHtml(it.title_th || it.raw_subject || '-') + '</div>' +
                    bulletsHtml +
                '</div>';
            });
            html += '</div>';
        }

        if (mods.length > 0) {
            html += '<div>' +
                '<div class="text-xs font-black text-gray-800 mb-2 flex items-center gap-1.5">' +
                    '<i class="fas fa-cubes text-emerald-600"></i>' +
                    '<span>ส่วนของระบบที่ได้รับผลกระทบ (' + mods.length + ' โมดูล &bull; ' + (thaiSummary.active_files || 0) + ' ไฟล์)</span>' +
                '</div>';

            mods.forEach(function (m) {
                const rolesStr = (m.roles && m.roles.length > 0) ? m.roles.join(', ') : '';
                const filesList = Array.isArray(m.files) ? m.files : [];
                let filesDetailHtml = '';
                if (filesList.length > 0) {
                    const rows = filesList.map(function (f) {
                        let stCls = 'bg-indigo-50 text-indigo-700';
                        if (f.protected) stCls = 'bg-emerald-50 text-emerald-700';
                        else if (f.status === 'added') stCls = 'bg-emerald-50 text-emerald-700';
                        else if (f.status === 'removed') stCls = 'bg-red-50 text-red-700';
                        const stLabel = f.protected ? 'ข้าม (ป้องกัน)' : (f.status_th || 'แก้ไขไฟล์');
                        return '<div class="flex items-center justify-between gap-2 py-1 border-t border-gray-100 text-[11px]">' +
                            '<div class="truncate">' +
                                '<span class="px-1.5 py-0.5 rounded text-[10px] font-bold mr-1.5 ' + stCls + '">' + escapeUpdHtml(stLabel) + '</span>' +
                                '<code class="text-gray-800">' + escapeUpdHtml(f.path) + '</code>' +
                            '</div>' +
                            '<span class="text-gray-400 whitespace-nowrap">' + escapeUpdHtml(f.role_th || '') + '</span>' +
                        '</div>';
                    }).join('');
                    filesDetailHtml = '<details class="mt-1.5"' + (compact ? '' : ' open') + '>' +
                        '<summary class="text-indigo-600 text-[11px] font-bold cursor-pointer">ดูรายชื่อไฟล์ (' + filesList.length + ' ไฟล์)</summary>' +
                        '<div class="mt-1">' + rows + '</div>' +
                    '</details>';
                }

                html += '<div class="border border-gray-200 rounded-xl p-3 mb-2 bg-white">' +
                    '<div class="flex items-center justify-between gap-2 flex-wrap">' +
                        '<div class="text-xs font-bold text-gray-900 flex items-center gap-1.5">' +
                            '<i class="fas ' + escapeUpdHtml(m.icon || 'fa-folder-open') + ' text-indigo-600"></i>' +
                            '<span>' + escapeUpdHtml(m.module) + '</span>' +
                        '</div>' +
                        '<span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 border border-gray-200 text-[10px] font-semibold">' + escapeUpdHtml(m.summary_th || '') + '</span>' +
                    '</div>' +
                    (rolesStr ? '<div class="text-[11px] text-gray-400 mt-0.5">ส่วนที่ปรับ: ' + escapeUpdHtml(rolesStr) + '</div>' : '') +
                    filesDetailHtml +
                '</div>';
            });
            html += '</div>';
        }

        return html || '<div class="text-gray-400 text-xs py-4 text-center">ไม่มีรายการเปลี่ยนแปลงเพิ่มเติม</div>';
    }

    function renderPreviewPanel(data) {
        const panel = document.getElementById('updPreviewPanel');
        const summaryBox = document.getElementById('updPreviewSummary');
        const commitsBox = document.getElementById('updPreviewCommits');
        const filesBox = document.getElementById('updPreviewFiles');
        const cBadge = document.getElementById('updCommitCountBadge');
        const fBadge = document.getElementById('updFileCountBadge');
        const pBadge = document.getElementById('updProtectedCountBadge');
        if (!panel || !commitsBox || !filesBox) return;

        const commits = Array.isArray(data.commits) ? data.commits : [];
        const files = Array.isArray(data.changed_files) ? data.changed_files : [];

        if (commits.length === 0 && files.length === 0) {
            panel.classList.add('hidden');
            return;
        }
        panel.classList.remove('hidden');

        if (summaryBox) summaryBox.innerHTML = renderThaiSummaryHtml(data.thai_summary, { compact: false });
        if (cBadge) cBadge.textContent = commits.length + ' commits';
        if (fBadge) fBadge.textContent = files.length + ' ไฟล์';
        if (pBadge) {
            if ((data.protected_files || 0) > 0) {
                pBadge.textContent = 'ข้าม ' + data.protected_files + ' ไฟล์ป้องกัน';
                pBadge.classList.remove('hidden');
            } else {
                pBadge.classList.add('hidden');
            }
        }

        if (commits.length > 0) {
            commitsBox.innerHTML = commits.map(function (c) {
                return '<div class="flex items-start justify-between gap-2 py-2 border-b border-gray-100 text-xs">' +
                    '<div class="min-w-0">' +
                        '<code class="text-indigo-700 font-mono font-bold mr-2">' + escapeUpdHtml(c.short_sha) + '</code>' +
                        '<span class="text-gray-800">' + escapeUpdHtml(c.message) + '</span>' +
                    '</div>' +
                    '<span class="text-gray-400 whitespace-nowrap text-[11px]">' + escapeUpdHtml(c.date || '') + '</span>' +
                '</div>';
            }).join('');
        } else {
            commitsBox.innerHTML = '<div class="text-gray-400 text-xs py-4 text-center">ไม่มี Commit ใหม่</div>';
        }

        if (files.length > 0) {
            filesBox.innerHTML = files.map(function (f) {
                let stColor = 'bg-indigo-50 text-indigo-700';
                let stLabel = 'แก้ไข';
                if (f.status === 'added') { stColor = 'bg-emerald-50 text-emerald-700'; stLabel = 'เพิ่มใหม่'; }
                else if (f.status === 'removed') { stColor = 'bg-red-50 text-red-700'; stLabel = 'ลบ'; }
                const protBadge = f.protected
                    ? '<span class="ml-1.5 px-1.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold"><i class="fas fa-shield-halved mr-0.5"></i>ข้ามอัตโนมัติ</span>'
                    : '';
                return '<div class="flex items-center justify-between gap-2 py-1.5 border-b border-gray-100 text-xs">' +
                    '<div class="truncate font-mono text-[11px]">' +
                        '<span class="inline-block text-center px-1.5 py-0.5 rounded font-sans font-bold text-[10px] mr-2 min-w-[54px] ' + stColor + '">' + stLabel + '</span>' +
                        escapeUpdHtml(f.filename) + protBadge +
                    '</div>' +
                    '<span class="whitespace-nowrap font-mono text-[11px]">' +
                        '<span class="text-emerald-600">+' + (f.additions || 0) + '</span> / <span class="text-red-500">-' + (f.deletions || 0) + '</span>' +
                    '</span>' +
                '</div>';
            }).join('');
        } else {
            filesBox.innerHTML = '<div class="text-gray-400 text-xs py-4 text-center">แสดงรายการไฟล์เมื่อมีการเปรียบเทียบกับ Commit เดิม</div>';
        }
    }

    window.switchUpdPreviewTab = function (tab) {
        const map = {
            summary: { box: document.getElementById('updPreviewSummary'), btn: document.getElementById('btnShowSummary') },
            commits: { box: document.getElementById('updPreviewCommits'), btn: document.getElementById('btnShowCommits') },
            files:   { box: document.getElementById('updPreviewFiles'),   btn: document.getElementById('btnShowFiles') }
        };
        Object.keys(map).forEach(function (k) {
            const active = (k === tab);
            if (map[k].box) map[k].box.classList.toggle('hidden', !active);
            if (map[k].btn) {
                map[k].btn.className = 'px-3 py-1 rounded-lg text-xs font-bold transition-all ' +
                    (active ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:text-gray-900');
            }
        });
    };

    window.onUpdTargetRefChange = function () {
        const sel = document.getElementById('updTargetRefSelect');
        if (sel && sel.value) {
            window.checkSystemUpdates(sel.value);
        }
    };

    window.checkSystemUpdates = async function (overrideRef) {
        const btn = document.getElementById('btnCheckUpdate');
        const idle = document.getElementById('updRemoteIdle');
        const resBox = document.getElementById('updRemoteResult');
        const metaBox = document.getElementById('updRemoteMeta');
        const errBox = document.getElementById('updRemoteError');
        const applyBtn = document.getElementById('btnApplyUpdate');

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังตรวจสอบ...';
        }
        if (errBox) errBox.classList.add('hidden');

        try {
            const refParam = overrideRef ? '&ref=' + encodeURIComponent(overrideRef) : '';
            const resp = await fetch(getBaseUrl() + '/settings/update-check?_t=' + Date.now() + refParam, {
                cache: 'no-store'
            });
            const json = await resp.json();

            if (!json || !json.status) {
                if (idle) idle.classList.add('hidden');
                if (resBox) resBox.classList.add('hidden');
                if (metaBox) metaBox.classList.add('hidden');
                if (errBox) {
                    const goCfgBtn = (json && json.needs_token)
                        ? ' <button type="button" onclick="switchSystemUpdateView(\'github\')" class="ml-1 underline font-bold text-red-800">ไปหน้าตั้งค่า GitHub &rarr;</button>'
                        : '';
                    errBox.innerHTML = '<i class="fas fa-triangle-exclamation mr-1"></i>' + escapeUpdHtml((json && json.message) || 'ไม่สามารถตรวจสอบอัปเดตได้') + goCfgBtn;
                    errBox.classList.remove('hidden');
                }
                const panel = document.getElementById('updPreviewPanel');
                if (panel) panel.classList.add('hidden');
                return;
            }

            lastCheckData = json;
            if (idle) idle.classList.add('hidden');
            if (resBox) resBox.classList.remove('hidden');
            if (metaBox) metaBox.classList.remove('hidden');

            updateCurrentStateUI(json.current);
            const initBranch = (window.SYSTEM_UPDATE_INIT && window.SYSTEM_UPDATE_INIT.branch) || json.branch || 'main';
            populateRefSelect(initBranch, json.tags, json.branch);

            const r = json.remote || {};
            const shaEl = document.getElementById('updRemoteSha');
            const msgEl = document.getElementById('updRemoteMsg');
            const dateEl = document.getElementById('updRemoteDate');
            const authEl = document.getElementById('updRemoteAuthor');
            const pill = document.getElementById('updStatusPill');

            if (shaEl) shaEl.textContent = r.short_sha || '-';
            if (msgEl) { msgEl.textContent = r.message || '-'; msgEl.title = r.full_message || r.message || ''; }
            if (dateEl) dateEl.textContent = r.date_local || '-';
            if (authEl) authEl.textContent = r.author || '-';

            if (pill) {
                if (json.has_update) {
                    pill.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-600 text-white';
                    pill.innerHTML = '<i class="fas fa-sparkles mr-1"></i>' + (json.ahead_by > 0 ? 'มีอัปเดตใหม่ ' + json.ahead_by + ' commits' : 'พร้อมอัปเดต');
                } else {
                    pill.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-gray-200 text-gray-700';
                    pill.innerHTML = '<i class="fas fa-check-double mr-1"></i>เป็นเวอร์ชันล่าสุดแล้ว';
                }
            }

            if (applyBtn) {
                applyBtn.classList.remove('hidden');
                if (json.has_update) {
                    applyBtn.className = 'px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-all inline-flex items-center gap-1.5';
                    applyBtn.innerHTML = '<i class="fas fa-rocket"></i> อัปเดตระบบตอนนี้';
                } else {
                    applyBtn.className = 'px-3.5 py-1.5 rounded-xl border border-indigo-200 bg-white hover:bg-indigo-50 text-indigo-700 text-xs font-bold transition-all inline-flex items-center gap-1.5';
                    applyBtn.innerHTML = '<i class="fas fa-rotate"></i> ซิงค์ไฟล์ซ้ำอีกครั้ง';
                }
            }

            renderPreviewPanel(json);
        } catch (err) {
            if (errBox) {
                errBox.innerHTML = '<i class="fas fa-wifi mr-1"></i>เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์: ' + escapeUpdHtml(err.message);
                errBox.classList.remove('hidden');
            }
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-rotate"></i> ตรวจสอบอัปเดตจาก GitHub';
            }
        }
    };

    window.confirmApplySystemUpdate = async function () {
        const sel = document.getElementById('updTargetRefSelect');
        const targetRef = sel ? sel.value : ((lastCheckData && lastCheckData.branch) || 'main');
        const remoteShort = (lastCheckData && lastCheckData.remote && lastCheckData.remote.short_sha) || targetRef;
        const remoteMsg = (lastCheckData && lastCheckData.remote && lastCheckData.remote.message) || '';
        const nextVer = (lastCheckData && lastCheckData.remote && lastCheckData.remote.next_version) || remoteShort;

        const doRun = async function () {
            try {
                let json;
                if (window.EduSyncUpdateProgressUI && typeof window.EduSyncUpdateProgressUI.runWithProgress === 'function') {
                    json = await window.EduSyncUpdateProgressUI.runWithProgress({
                        mode: 'update',
                        endpoint: 'update-apply',
                        payload: { ref: targetRef },
                        title: 'กำลังอัปเดตระบบเป็น v' + nextVer
                    });
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'กำลังอัปเดตระบบ...',
                            html: 'กำลังดาวน์โหลดแพ็กเกจจาก GitHub สำรองไฟล์เดิม และสลับไฟล์อย่างปลอดภัย<br><small class="text-gray-500">กรุณาอย่าปิดหน้าต่างนี้</small>',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            didOpen: function () { Swal.showLoading(); }
                        });
                    }
                    json = await postEndpoint('update-apply', { ref: targetRef });
                }

                if (json && json.status) {
                    const idxInfo = json.schema && json.schema.ran
                        ? '<br>ซิงค์ MongoDB Indexes แล้ว (' + (json.schema.synced_indexes || 0) + ' รายการ)'
                        : '';
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'success',
                            title: 'อัปเดตระบบสำเร็จ!',
                            html: '<div class="text-xs sm:text-sm text-left leading-relaxed">' +
                                '<strong>เวอร์ชันใหม่:</strong> <code>v' + escapeUpdHtml(json.site_version || json.to_short) + '</code> (commit <code>' + escapeUpdHtml(json.to_short) + '</code>)<br>' +
                                '<strong>อัปเดต:</strong> ' + (json.updated_count || 0) + ' ไฟล์ &bull; <strong>เพิ่มใหม่:</strong> ' + (json.added_count || 0) + ' ไฟล์ &bull; <strong>ข้ามไฟล์ป้องกัน:</strong> ' + (json.protected_count || 0) + ' ไฟล์<br>' +
                                '<strong>Snapshot สำรอง:</strong> <code>' + escapeUpdHtml(json.snapshot_id || 'ไม่เปลี่ยนแปลงไฟล์') + '</code>' +
                                idxInfo +
                                '<br><strong>เวลาที่ใช้:</strong> ' + ((json.duration_ms || 0) / 1000).toFixed(2) + ' วินาที' +
                                '</div>',
                            confirmButtonText: 'รีเฟรชหน้าเว็บ',
                            confirmButtonColor: '#16a34a'
                        });
                        window.location.href = getBaseUrl() + '/settings?tab=updates';
                    } else {
                        alert(json.message);
                        window.location.reload();
                    }
                } else {
                    toast('error', 'อัปเดตไม่สำเร็จ', (json && json.message) || 'เกิดข้อผิดพลาดไม่ทราบสาเหตุ');
                    await refreshOverview();
                }
            } catch (err) {
                toast('error', 'เกิดข้อผิดพลาด', err.message || 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
            }
        };

        if (typeof Swal !== 'undefined') {
            const summaryBody = (lastCheckData && lastCheckData.thai_summary)
                ? renderThaiSummaryHtml(lastCheckData.thai_summary, { compact: true })
                : (remoteMsg ? '<div class="border border-gray-200 rounded-xl p-3 bg-gray-50 text-xs">' + escapeUpdHtml(remoteMsg) + '</div>' : '');

            const c = await Swal.fire({
                icon: 'info',
                title: 'ยืนยันการอัปเดตระบบ?',
                width: 'min(680px, 95vw)',
                html: '<div class="text-left">' +
                    '<div class="flex items-center justify-between flex-wrap gap-2 p-3 rounded-xl bg-indigo-50 border border-indigo-200 mb-3 text-xs">' +
                        '<div><strong>เป้าหมาย:</strong> <code>' + escapeUpdHtml(targetRef) + '</code> &rarr; เวอร์ชัน <code class="font-bold text-indigo-700">v' + escapeUpdHtml(nextVer) + '</code></div>' +
                        (lastCheckData && lastCheckData.thai_summary
                            ? '<span class="px-2 py-0.5 rounded-full bg-indigo-600 text-white font-bold">' + escapeUpdHtml(lastCheckData.thai_summary.headline || '') + '</span>'
                            : '') +
                    '</div>' +
                    '<div style="max-height: 340px; overflow-y: auto; padding-right: 4px;">' + summaryBody + '</div>' +
                    '<div class="mt-3 pt-2 border-t border-gray-100 text-xs text-emerald-700">' +
                        '<i class="fas fa-shield-halved mr-1"></i>ระบบจะสำรองไฟล์เดิมอัตโนมัติ (Rollback ได้), เปลี่ยนเลขเวอร์ชันเป็น <code>v' + escapeUpdHtml(nextVer) + '</code> และไม่เขียนทับ <code>.env</code>, <code>.htaccess</code>, <code>assets/uploads/</code>' +
                    '</div>' +
                '</div>',
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-rocket mr-1"></i>ยืนยัน อัปเดตเลย',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#16a34a'
            });
            if (c.isConfirmed) {
                await doRun();
            }
        } else if (confirm('ยืนยันอัปเดตระบบเป็น ' + remoteShort + ' ?')) {
            await doRun();
        }
    };

    window.saveSystemUpdateConfig = async function (ev) {
        if (ev) ev.preventDefault();
        const btn = document.getElementById('btnSaveUpdConfig');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังบันทึก...';
        }
        try {
            const payload = {
                repo: (document.getElementById('updCfgRepo') || {}).value || '',
                branch: (document.getElementById('updCfgBranch') || {}).value || 'main',
                token: (document.getElementById('updCfgToken') || {}).value || '',
                exclude_paths: (document.getElementById('updCfgExcludes') || {}).value || '',
                auto_migrate: (document.getElementById('updCfgAutoMigrate') && document.getElementById('updCfgAutoMigrate').checked) ? '1' : '0'
            };
            const json = await postEndpoint('update-save-config', payload);
            if (json && json.status) {
                const tokEl = document.getElementById('updCfgToken');
                if (tokEl) tokEl.value = '';
                if (window.SYSTEM_UPDATE_INIT && json.config) {
                    window.SYSTEM_UPDATE_INIT.branch = json.config.branch;
                    window.SYSTEM_UPDATE_INIT.repo = json.config.repo;
                }
                toast('success', 'บันทึกสำเร็จ', json.message);
                await refreshOverview();
            } else {
                toast('error', 'บันทึกไม่สำเร็จ', (json && json.message) || 'ตรวจสอบข้อมูลอีกครั้ง');
            }
        } catch (err) {
            toast('error', 'เกิดข้อผิดพลาด', err.message);
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-save"></i> บันทึกการตั้งค่า GitHub';
            }
        }
    };

    window.clearGithubUpdateToken = async function () {
        if (typeof Swal !== 'undefined') {
            const c = await Swal.fire({
                icon: 'warning',
                title: 'ล้าง GitHub Token?',
                text: 'หาก Repo เป็น Private จะไม่สามารถดึงอัปเดตได้จนกว่าจะใส่ Token ใหม่',
                showCancelButton: true,
                confirmButtonText: 'ยืนยันล้าง Token',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#dc2626'
            });
            if (!c.isConfirmed) return;
        }
        const json = await postEndpoint('update-save-config', {
            repo: (document.getElementById('updCfgRepo') || {}).value || '',
            branch: (document.getElementById('updCfgBranch') || {}).value || 'main',
            exclude_paths: (document.getElementById('updCfgExcludes') || {}).value || '',
            auto_migrate: (document.getElementById('updCfgAutoMigrate') && document.getElementById('updCfgAutoMigrate').checked) ? '1' : '0',
            clear_token: '1'
        });
        if (json && json.status) {
            toast('success', 'ล้าง Token เรียบร้อยแล้ว');
            await refreshOverview();
        } else {
            toast('error', 'ดำเนินการไม่สำเร็จ', (json && json.message) || '');
        }
    };

    window.rollbackSystemSnapshot = async function (snapshotId, targetLabel) {
        let confirmed = false;
        if (typeof Swal !== 'undefined') {
            const c = await Swal.fire({
                icon: 'warning',
                title: 'ยืนยันการย้อนกลับระบบ (Rollback)?',
                html: 'ระบบจะคืนค่าไฟล์เดิมทั้งหมดจาก Snapshot <code>' + escapeUpdHtml(snapshotId) + '</code> (กลับไปเวอร์ชัน <code>' + escapeUpdHtml(targetLabel) + '</code>) และลบไฟล์ที่เพิ่งเพิ่มใหม่ในรอบนั้น',
                showCancelButton: true,
                confirmButtonText: 'ยืนยัน ย้อนกลับเลย',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#d97706'
            });
            confirmed = c.isConfirmed;
        } else {
            confirmed = confirm('ยืนยันย้อนกลับ Snapshot ' + snapshotId + ' ?');
        }
        if (!confirmed) return;

        try {
            let json;
            if (window.EduSyncUpdateProgressUI && typeof window.EduSyncUpdateProgressUI.runWithProgress === 'function') {
                json = await window.EduSyncUpdateProgressUI.runWithProgress({
                    mode: 'rollback',
                    endpoint: 'update-rollback',
                    payload: { snapshot_id: snapshotId },
                    title: 'กำลังย้อนกลับระบบไปเวอร์ชัน ' + targetLabel
                });
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'กำลังย้อนกลับระบบ...',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: function () { Swal.showLoading(); }
                    });
                }
                json = await postEndpoint('update-rollback', { snapshot_id: snapshotId });
            }
            if (json && json.status) {
                if (typeof Swal !== 'undefined') {
                    await Swal.fire({
                        icon: 'success',
                        title: 'ย้อนกลับระบบสำเร็จ',
                        text: json.message,
                        confirmButtonText: 'รีเฟรชหน้าเว็บ',
                        confirmButtonColor: '#2563eb'
                    });
                    window.location.href = getBaseUrl() + '/settings?tab=updates';
                } else {
                    alert(json.message);
                    window.location.reload();
                }
            } else {
                toast('error', 'ย้อนกลับไม่สำเร็จ', (json && json.message) || '');
                await refreshOverview();
            }
        } catch (err) {
            toast('error', 'เกิดข้อผิดพลาด', err.message);
        }
    };

    window.deleteSystemSnapshot = async function (snapshotId) {
        if (typeof Swal !== 'undefined') {
            const c = await Swal.fire({
                icon: 'warning',
                title: 'ลบไฟล์สำรอง Snapshot?',
                text: 'ลบแล้วจะไม่สามารถใช้จุดนี้ย้อนกลับได้อีก',
                showCancelButton: true,
                confirmButtonText: 'ลบเลย',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#dc2626'
            });
            if (!c.isConfirmed) return;
        }
        const json = await postEndpoint('update-delete-snapshot', { snapshot_id: snapshotId });
        if (json && json.status) {
            await refreshOverview();
            toast('success', 'ลบ Snapshot แล้ว', json.message);
        } else {
            toast('error', 'ลบไม่สำเร็จ', (json && json.message) || '');
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        const init = window.SYSTEM_UPDATE_INIT || {};
        renderSnapshots(init.snapshots || []);
        renderHistory(init.history || []);
        if (init.sub === 'github') {
            window.switchSystemUpdateView('github');
        }
    });
})();
