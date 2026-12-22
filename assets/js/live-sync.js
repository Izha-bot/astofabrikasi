/**
 * ASTO FABRIKASI - Real-Time Report Synchronization & Timestamp Utilities
 * Menjaga tampilan Admin, Welder, dan Pengguna selalu tersinkronisasi tanpa refresh halaman.
 */
(function (window, document) {
    'use strict';

    const SYNC_CHANNEL_NAME = 'asto_reports_sync_v1';
    const STORAGE_KEY = 'asto_reports_sync_ping';

    function esc(v) {
        if (window.AstoUI && typeof window.AstoUI.escapeHtml === 'function') {
            return window.AstoUI.escapeHtml(v);
        }
        return String(v ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function formatNowWib() {
        const d = new Date();
        // Format strictly to dd/mm/YYYY HH:mm:ss WIB in Asia/Jakarta if supported
        try {
            const parts = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Jakarta',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            }).formatToParts(d);
            const map = {};
            parts.forEach((p) => { map[p.type] = p.value; });
            return `${map.day}/${map.month}/${map.year} ${map.hour}:${map.minute}:${map.second} WIB`;
        } catch (_) {
            return `${pad2(d.getDate())}/${pad2(d.getMonth() + 1)}/${d.getFullYear()} ${pad2(d.getHours())}:${pad2(d.getMinutes())}:${pad2(d.getSeconds())} WIB`;
        }
    }

    function startLiveClocks() {
        const els = document.querySelectorAll('[data-live-clock="true"]');
        if (!els.length) return;
        const tick = () => {
            const txt = formatNowWib();
            els.forEach((el) => { el.textContent = txt; });
        };
        tick();
        setInterval(tick, 1000);
    }

    function renderThumbsHtml(photoUrl, resultPhotoUrl, desc, lokasi) {
        if (!photoUrl && !resultPhotoUrl) {
            return '<div class="thumb-placeholder" title="Belum ada foto"><i class="fas fa-image"></i></div>';
        }
        const safeDesc = desc || 'Foto Laporan';
        let html = '<div class="thumb-stack">';
        if (photoUrl) {
            html += `<div class="position-relative" title="Foto Request (klik untuk memperbesar)">`
                + `<img src="${esc(photoUrl)}" alt="Foto Request" class="table-img-thumb js-lightbox"`
                + ` data-src="${esc(photoUrl)}"`
                + ` data-title="${esc(safeDesc + ' — Foto Request')}"`
                + ` data-subtitle="${esc(lokasi || '')}">`
                + `<span class="thumb-tag is-req">Req</span>`
                + `</div>`;
        }
        if (resultPhotoUrl) {
            html += `<div class="position-relative" title="Foto Hasil Pengerjaan (klik untuk memperbesar)">`
                + `<img src="${esc(resultPhotoUrl)}" alt="Foto Hasil Pengerjaan" class="table-img-thumb js-lightbox"`
                + ` data-src="${esc(resultPhotoUrl)}"`
                + ` data-title="${esc(safeDesc + ' — Foto Hasil Pengerjaan')}"`
                + ` data-subtitle="${esc(lokasi || '')}">`
                + `<span class="thumb-tag is-res">Hasil</span>`
                + `</div>`;
        }
        html += '</div>';
        return html;
    }

    function renderTimeStackHtml(req) {
        const created = req.created_at_fmt || '-';
        const updated = req.updated_at_fmt || created;
        const period = req.month || '-';
        return `<div class="timestamp-stack" title="Dibuat: ${esc(req.created_at_full || created)} | Diperbarui: ${esc(req.updated_at_full || updated)} | Periode: ${esc(period)}">
            <span class="ts-row ts-primary"><span class="ts-badge is-create" title="Dibuat">D</span>${esc(created)}</span>
            <span class="ts-row ts-secondary"><span class="ts-badge is-update" title="Diperbarui">U</span>${esc(updated)}</span>
        </div>`;
    }

    function renderTimestampGridHtml(d) {
        const items = [
            { label: 'Dibuat', val: d.created_at_full || '-' },
            { label: 'Terakhir Diperbarui', val: d.updated_at_full || d.created_at_full || '-' },
            { label: 'Update Status Terakhir', val: d.status_updated_at_full || d.updated_at_full || '-' },
            { label: 'Diverifikasi', val: d.verified_at_full || '-' },
            { label: 'Ditugaskan', val: d.assigned_at_full || '-' },
            { label: 'Mulai Pengerjaan', val: d.started_at_full || '-' },
            { label: 'Selesai Dikerjakan', val: d.completed_at_full || '-' },
            { label: 'Ditutup / Dinilai', val: d.close_date_full || '-' },
        ];
        return items.map((item) => `
            <div class="ts-grid-item">
                <div class="ts-label">${esc(item.label)}</div>
                <div class="ts-val">${esc(item.val)}</div>
            </div>
        `).join('');
    }

    function actionLabel(action) {
        const map = {
            CREATE: { text: 'CREATE (Dibuat)', cls: 'bg-success text-white' },
            UPDATE: { text: 'UPDATE (Diperbarui)', cls: 'bg-warning text-dark' },
            STATUS_CHANGE: { text: 'STATUS (Diubah)', cls: 'bg-primary text-white' },
            DELETE: { text: 'DELETE (Dihapus)', cls: 'bg-danger text-white' },
        };
        return map[action] || { text: action || 'INFO', cls: 'bg-secondary text-white' };
    }

    function renderAuditLogsHtml(logs) {
        if (!Array.isArray(logs) || logs.length === 0) {
            return '<div class="text-muted small fst-italic py-2">Belum ada riwayat aktivitas tercatat.</div>';
        }
        return logs.map((log) => {
            const act = String(log.action || 'INFO').replace(/[^A-Z_]/g, '');
            const meta = actionLabel(act);
            const actor = log.actor_nama ? `${log.actor_nama} (${log.user_knrp || '-'})` : (log.user_knrp || 'Sistem');
            const entityCode = Number(log.entity_id || 0) > 0
                ? ` • REP-${String(log.entity_id).padStart(5, '0')}`
                : '';
            return `
                <div class="audit-timeline-item action-${esc(act)}">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                        <div>
                            <span class="badge ${meta.cls} px-2 py-0" style="font-size: 0.65rem;">${esc(meta.text)}</span>
                            <span class="fw-semibold text-dark ms-1">${esc(entityCode.replace(/^ • /, ''))}</span>
                        </div>
                        <span class="audit-ts"><i class="far fa-clock me-1"></i>${esc(log.created_at_full || log.created_at || '-')}</span>
                    </div>
                    <div class="text-dark">${esc(log.description || '-')}</div>
                    <div class="text-muted" style="font-size: 0.7rem;">Oleh: ${esc(actor)}</div>
                </div>
            `;
        }).join('');
    }

    function updateNotificationsUI(unread, notifications, baseUrl) {
        const toggleBtn = document.getElementById('notifToggle');
        const listEl = document.getElementById('notifDropdownList');
        const actionsEl = document.getElementById('notifHeaderActions');
        const effectiveBase = baseUrl || toggleBtn?.dataset.baseurl || '';

        if (toggleBtn) {
            let badge = document.getElementById('notifBadgeCount');
            if (unread > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.id = 'notifBadgeCount';
                    badge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger';
                    badge.style.fontSize = '0.62rem';
                    toggleBtn.appendChild(badge);
                }
                badge.textContent = unread > 99 ? '99+' : String(unread);
            } else if (badge) {
                badge.remove();
            }
        }

        if (actionsEl) {
            if (unread > 0) {
                if (!document.getElementById('markAllNotifBtn')) {
                    actionsEl.innerHTML = `<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-success fw-semibold" id="markAllNotifBtn" data-baseurl="${esc(effectiveBase)}" style="font-size: 0.78rem;">Tandai semua dibaca</button>`;
                    document.getElementById('markAllNotifBtn')?.addEventListener('click', async function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        const fd = new FormData();
                        fd.append('action', 'mark_all_read');
                        try {
                            const res = await fetch(`${effectiveBase}/ajax/notifications`, { method: 'POST', body: fd });
                            const json = await res.json();
                            if (json.status === 'success') {
                                updateNotificationsUI(0, [], effectiveBase);
                                window.AstoUI?.toast('success', 'Semua notifikasi ditandai sudah dibaca.');
                            }
                        } catch (_) {}
                    });
                }
            } else {
                actionsEl.innerHTML = '';
            }
        }

        if (listEl && Array.isArray(notifications)) {
            if (notifications.length === 0) {
                listEl.innerHTML = '<li><span class="dropdown-item-text text-muted small py-3 d-block text-center">Tidak ada notifikasi baru.</span></li>';
            } else {
                listEl.innerHTML = notifications.map((n) => `
                    <li class="border-bottom">
                        <div class="px-3 py-2">
                            <strong class="d-block small text-dark">${esc(n.title || 'Pembaruan')}</strong>
                            <span class="small text-muted d-block">${esc(n.message || '')}</span>
                            <small class="text-secondary" style="font-size: 0.7rem; font-variant-numeric: tabular-nums;">
                                <i class="far fa-clock me-1"></i>${esc(n.created_at_fmt || n.created_at || '')}
                            </small>
                        </div>
                    </li>
                `).join('');
            }
        }
    }

    function createLiveSync(options) {
        const baseUrl = options.baseUrl || '';
        const intervalMs = options.intervalMs || 3000;
        const indicatorEl = options.indicatorSelector ? document.querySelector(options.indicatorSelector) : null;
        const onUpdate = typeof options.onUpdate === 'function' ? options.onUpdate : () => {};

        let lastVersion = '';
        let lastNotifSig = '';
        let lastRowsMap = new Map();
        let inFlight = false;
        let timerId = null;
        let isFirstSync = true;
        let channel = null;

        try {
            if ('BroadcastChannel' in window) {
                channel = new BroadcastChannel(SYNC_CHANNEL_NAME);
                channel.onmessage = () => {
                    syncNow(false);
                };
            }
        } catch (_) {
            channel = null;
        }

        window.addEventListener('storage', (ev) => {
            if (ev.key === STORAGE_KEY) {
                syncNow(false);
            }
        });

        function setIndicator(state, text) {
            if (!indicatorEl) return;
            indicatorEl.classList.remove('syncing', 'offline');
            if (state === 'syncing') indicatorEl.classList.add('syncing');
            if (state === 'offline') indicatorEl.classList.add('offline');
            const label = indicatorEl.querySelector('.live-sync-text') || indicatorEl;
            label.textContent = text;
        }

        function broadcastChange(meta = {}) {
            try {
                if (channel) channel.postMessage({ at: Date.now(), ...meta });
                localStorage.setItem(STORAGE_KEY, String(Date.now()));
            } catch (_) {}
        }

        async function syncNow(silentLocal = false) {
            if (inFlight) return;
            inFlight = true;
            if (!isFirstSync && indicatorEl && !indicatorEl.classList.contains('offline')) {
                setIndicator('syncing', 'Menyinkronkan...');
            }

            try {
                const fd = new FormData();
                if (lastVersion) fd.append('last_version', lastVersion);

                const res = await fetch(`${baseUrl}/ajax/sync_requests`, { method: 'POST', body: fd });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const json = await res.json();

                if (json.notif_sig && json.notif_sig !== lastNotifSig) {
                    lastNotifSig = json.notif_sig;
                    updateNotificationsUI(Number(json.notif_unread || 0), json.notifications || [], baseUrl);
                }

                const timeLabel = json.server_time || formatNowWib();
                setIndicator('ok', `Live • ${timeLabel}`);

                if (json.status === 'unchanged') {
                    lastVersion = json.version || lastVersion;
                    return;
                }

                if (json.status === 'updated' && Array.isArray(json.data)) {
                    const changedIds = new Set();
                    const nextMap = new Map();
                    const statusChanges = [];

                    json.data.forEach((row) => {
                        const prev = lastRowsMap.get(String(row.id));
                        nextMap.set(String(row.id), row);
                        if (!isFirstSync) {
                            if (!prev) {
                                changedIds.add(String(row.id));
                                if (!silentLocal) {
                                    statusChanges.push(`Laporan baru #${row.code_admin || row.id} ditambahkan`);
                                }
                            } else if (
                                prev.status !== row.status
                                || prev.updated_at !== row.updated_at
                                || prev.welder_id !== row.welder_id
                                || prev.photo !== row.photo
                                || prev.result_photo !== row.result_photo
                            ) {
                                changedIds.add(String(row.id));
                                if (!silentLocal && prev.status !== row.status) {
                                    statusChanges.push(`${row.code_admin || ('#' + row.id)} → "${row.status}" (${row.status_updated_at_full || timeLabel})`);
                                }
                            }
                        }
                    });

                    lastRowsMap = nextMap;
                    lastVersion = json.version || lastVersion;
                    onUpdate(json, { changedIds, isFirstSync, silentLocal });

                    if (!isFirstSync && !silentLocal && statusChanges.length > 0 && statusChanges.length <= 3) {
                        window.AstoUI?.toast('info', statusChanges.join(' | '), 'Pembaruan Langsung');
                    }
                    isFirstSync = false;
                }
            } catch (_) {
                setIndicator('offline', 'Offline • Mencoba ulang...');
            } finally {
                inFlight = false;
            }
        }

        function start() {
            syncNow(true);
            timerId = setInterval(() => {
                if (document.visibilityState === 'visible') {
                    syncNow(false);
                }
            }, intervalMs);

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    syncNow(false);
                }
            });
            window.addEventListener('focus', () => {
                syncNow(false);
            });
        }

        function stop() {
            if (timerId) clearInterval(timerId);
            if (channel) {
                try { channel.close(); } catch (_) {}
            }
        }

        start();
        return { syncNow, broadcastChange, stop, getRowById: (id) => lastRowsMap.get(String(id)) || null };
    }

    async function loadRequestHistory({ baseUrl, id, containerEl }) {
        if (!containerEl) return;
        containerEl.innerHTML = '<div class="small text-muted py-2"><span class="spinner-border spinner-border-sm me-2"></span>Memuat riwayat...</div>';
        try {
            const fd = new FormData();
            fd.append('action', 'by_request');
            fd.append('id', id);
            const res = await fetch(`${baseUrl}/ajax/request_history`, { method: 'POST', body: fd });
            const json = await res.json();
            if (json.status === 'success') {
                containerEl.innerHTML = renderAuditLogsHtml(json.data || []);
            } else {
                containerEl.innerHTML = `<div class="small text-danger">${esc(json.message || 'Gagal memuat riwayat.')}</div>`;
            }
        } catch (_) {
            containerEl.innerHTML = '<div class="small text-danger">Gagal terhubung ke server.</div>';
        }
    }

    document.addEventListener('DOMContentLoaded', startLiveClocks);

    window.AstoLiveSync = {
        create: createLiveSync,
        formatNowWib,
        renderThumbsHtml,
        renderTimeStackHtml,
        renderTimestampGridHtml,
        renderAuditLogsHtml,
        loadRequestHistory,
        broadcastGlobal() {
            try {
                if ('BroadcastChannel' in window) {
                    const ch = new BroadcastChannel(SYNC_CHANNEL_NAME);
                    ch.postMessage({ at: Date.now() });
                    ch.close();
                }
                localStorage.setItem(STORAGE_KEY, String(Date.now()));
            } catch (_) {}
        },
    };
})(window, document);
