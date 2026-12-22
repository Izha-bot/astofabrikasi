/**
 * ASTO FABRIKASI - Shared Admin Fabrication Requests CRUD Controller (Real-Time, No Reload)
 * Digunakan oleh admin/dashboard.php dan admin/report.php
 */
(function (window, document) {
    'use strict';

    function esc(v) {
        return AstoUI.escapeHtml(v);
    }

    window.initAdminRequestsPage = function (opts) {
        const baseUrl = opts.baseUrl || '';
        const mode = opts.mode || 'dashboard'; // 'dashboard' | 'report'
        const tbody = document.querySelector(opts.tbodySelector);
        if (!tbody) return;

        let activeDetailId = null;
        let liveSync = null;

        const tableManager = new window.AstoTableManager({
            tbody: opts.tbodySelector,
            searchInput: opts.searchSelector,
            filterTabs: opts.filterTabsSelector,
            paginationList: opts.paginationListSelector,
            paginationInfo: opts.paginationInfoSelector,
            totalCountEl: opts.totalCountSelector,
            selectAllCheckbox: opts.selectAllSelector,
            rowCheckboxSelector: opts.rowCheckboxSelector,
            bulkBar: opts.bulkBarSelector,
            selectedBadge: opts.selectedBadgeSelector,
            bulkCancelBtn: opts.bulkCancelSelector,
            colspan: opts.colspan || 7,
            rowsPerPage: 10,
        });

        // Image previews for add/edit/photo modals (Request & Hasil Pengerjaan)
        AstoUI.bindImagePreview('#addFoto', '#addFotoPreview', '#addFotoPreviewWrap');
        AstoUI.bindImagePreview('#addResultFoto', '#addResultFotoPreview', '#addResultFotoPreviewWrap');
        AstoUI.bindImagePreview('#editFoto', '#editFotoPreview', '#editFotoPreviewWrap');
        AstoUI.bindImagePreview('#editResultFoto', '#editResultFotoPreview', '#editResultFotoPreviewWrap');
        AstoUI.bindImagePreview('#photoFile', '#photoFilePreview', '#photoFilePreviewWrap');
        AstoUI.bindImagePreview('#photoResultFile', '#photoResultFilePreview', '#photoResultFilePreviewWrap');

        function setModalImageState({ inputId, previewId, wrapId, removeWrapId, removeCheckId, emptyNoteId, existingUrl }) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(previewId);
            const wrap = document.getElementById(wrapId);
            const removeWrap = removeWrapId ? document.getElementById(removeWrapId) : null;
            const removeCheck = removeCheckId ? document.getElementById(removeCheckId) : null;
            const emptyNote = emptyNoteId ? document.getElementById(emptyNoteId) : null;

            if (input) input.value = '';
            if (removeCheck) removeCheck.checked = false;

            if (existingUrl) {
                if (preview) {
                    preview.src = existingUrl;
                    preview.dataset.src = existingUrl;
                    preview.dataset.existingSrc = existingUrl;
                    preview.dataset.hasExisting = '1';
                }
                wrap?.classList.remove('d-none');
                removeWrap?.classList.remove('d-none');
                emptyNote?.classList.add('d-none');
            } else {
                if (preview) {
                    preview.src = '';
                    delete preview.dataset.src;
                    delete preview.dataset.existingSrc;
                    delete preview.dataset.hasExisting;
                }
                wrap?.classList.add('d-none');
                removeWrap?.classList.add('d-none');
                emptyNote?.classList.remove('d-none');
            }

            if (input && removeCheck && !input.dataset.removeSyncBound) {
                input.dataset.removeSyncBound = '1';
                input.addEventListener('change', function () {
                    if (this.files && this.files.length > 0) {
                        removeCheck.checked = false;
                    }
                });
            }
        }

        function buildActionButtons(req) {
            const id = req.id;
            const photoUrl = req.photo_url || '';
            const resUrl = req.result_photo_url || '';
            return `
                <div class="action-group">
                    <button type="button" class="btn btn-outline-dark btn-icon-sq admin-detail-btn"
                        data-id="${id}" title="Lihat Detail &amp; Riwayat">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button type="button" class="btn btn-outline-success btn-icon-sq update-status-btn"
                        data-id="${id}"
                        data-desc="${esc(req.description || '')}"
                        data-status="${esc(req.status || '')}"
                        data-remark="${esc(req.remark || '')}"
                        title="Ubah Status">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-icon-sq assign-welder-btn"
                        data-id="${id}"
                        data-desc="${esc(req.description || '')}"
                        data-welder-id="${req.welder_id || 0}"
                        title="Tugaskan Welder">
                        <i class="fas fa-hard-hat"></i>
                    </button>
                    <button type="button" class="btn btn-outline-info btn-icon-sq edit-report-btn"
                        data-id="${id}"
                        data-desc="${esc(req.description || '')}"
                        data-month="${esc(req.month || '')}"
                        data-qty="${req.qty || 1}"
                        data-keperluan="${esc(req.keperluan || '')}"
                        data-lokasi="${esc(req.lokasi || '')}"
                        data-status="${esc(req.status || '')}"
                        data-welder-id="${req.welder_id || 0}"
                        data-remark="${esc(req.remark || '')}"
                        data-photo="${esc(photoUrl)}"
                        data-result-photo="${esc(resUrl)}"
                        data-created-at-full="${esc(req.created_at_full || '-')}"
                        data-updated-at-full="${esc(req.updated_at_full || '-')}"
                        title="Edit Laporan">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-icon-sq photo-report-btn"
                        data-id="${id}"
                        data-desc="${esc(req.description || '')}"
                        data-photo="${esc(photoUrl)}"
                        data-result-photo="${esc(resUrl)}"
                        title="Kelola Foto Request &amp; Hasil">
                        <i class="fas fa-camera"></i>
                    </button>
                    <a class="btn btn-outline-danger btn-icon-sq"
                        href="${esc(baseUrl)}/generate_pdf.php?id=${id}"
                        target="_blank" rel="noopener" title="Unduh PDF">
                        <i class="fas fa-file-pdf"></i>
                    </a>
                    <button type="button" class="btn btn-outline-danger btn-icon-sq delete-report-btn"
                        data-id="${id}"
                        data-desc="${esc(req.description || '')}"
                        title="Hapus Laporan">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>`;
        }

        function buildRowHtml(req, index, isHighlighted) {
            const st = req.status || 'Draft';
            const checkboxClass = mode === 'report' ? 'row-select-check-report' : 'row-select-check';
            const thumbs = window.AstoLiveSync.renderThumbsHtml(req.photo_url || '', req.result_photo_url || '', req.description || '', req.lokasi || '');
            const searchText = [req.description, req.lokasi, req.month, req.welder_nama, req.user_nama, st, req.code_admin]
                .filter(Boolean).join(' ').toLowerCase();
            const welderHtml = req.welder_nama
                ? `<span class="welder-pill" title="${esc(req.welder_nama)}"><i class="fas fa-hard-hat text-warning"></i><span class="text-truncate">${esc(req.welder_nama)}</span></span>`
                : `<span class="welder-pill is-empty">Belum Ada</span>`;
            const statusHtml = `
                <div class="status-cell">
                    <span class="badge ${esc(req.badge_class || 'badge-draft')}">${esc(st)}</span>
                    <span class="status-time" title="Update status: ${esc(req.status_updated_at_full || req.updated_at_full || '-')}">
                        <i class="far fa-clock me-1"></i>${esc(req.status_updated_at_fmt || req.updated_at_fmt || '-')}
                    </span>
                </div>`;
            const timeHtml = window.AstoLiveSync.renderTimeStackHtml(req);
            const highlightCls = isHighlighted ? 'row-just-updated' : '';

            return `
                <tr data-id="${req.id}" data-status-category="${esc(req.status_category || 'menunggu')}"
                    data-search-text="${esc(searchText)}" class="${highlightCls}">
                    <td class="col-check">
                        <input type="checkbox" class="${checkboxClass}" value="${req.id}">
                    </td>
                    <td class="col-no text-muted fw-semibold row-number">${index + 1}</td>
                    <td class="col-report">
                        <div class="report-cell">
                            ${thumbs}
                            <div class="report-cell-body">
                                <span class="report-title" title="${esc(req.description || '-')}">${esc(req.description || '-')}</span>
                                <div class="report-meta">
                                    <span class="report-meta-code">${esc(req.code_admin)}</span>
                                    <span class="report-meta-qty">Qty: ${req.qty || 1}</span>
                                    <span class="report-meta-loc" title="${esc(req.lokasi || '-')}"><i class="fas fa-map-marker-alt text-danger"></i>${esc(req.lokasi || '-')}</span>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="col-time">${timeHtml}</td>
                    <td class="col-welder">${welderHtml}</td>
                    <td class="col-status">${statusHtml}</td>
                    <td class="col-actions">${buildActionButtons(req)}</td>
                </tr>`;
        }

        function fillDetailModal(d) {
            activeDetailId = String(d.id);
            document.getElementById('detailReqCode').textContent = d.code_admin || `REP-${String(d.id).padStart(5, '0')}`;
            document.getElementById('detailReqDesc').textContent = d.description || '-';
            document.getElementById('detailReqUser').textContent = `${d.user_nama || '-'} (${d.request_by_knrp || '-'})`;
            document.getElementById('detailReqMonth').textContent = d.month || '-';
            document.getElementById('detailReqQty').textContent = `${d.qty || 1} unit`;
            document.getElementById('detailReqKeperluan').textContent = d.keperluan || '-';
            document.getElementById('detailReqLokasi').textContent = d.lokasi || '-';
            document.getElementById('detailReqWelder').textContent = d.welder_nama || 'Belum ditugaskan';

            const stEl = document.getElementById('detailReqStatus');
            if (stEl) {
                stEl.textContent = d.status || '-';
                stEl.className = `badge ${d.badge_class || 'badge-draft'}`;
            }
            document.getElementById('detailReqRemark').textContent = d.remark || '-';

            const imagesCol = document.getElementById('detailReqImagesCol');
            const photoWrap = document.getElementById('detailReqPhotoWrap');
            const photoImg = document.getElementById('detailReqPhoto');
            const resultWrap = document.getElementById('detailReqResultPhotoWrap');
            const resultImg = document.getElementById('detailReqResultPhoto');

            const reqUrl = d.photo_url || '';
            const resUrl = d.result_photo_url || '';

            if (reqUrl) {
                photoImg.src = reqUrl;
                photoImg.dataset.src = reqUrl;
                photoImg.dataset.title = `${d.description || 'Laporan'} — Foto Request`;
                photoWrap.classList.remove('d-none');
            } else {
                photoImg.src = '';
                photoWrap.classList.add('d-none');
            }

            if (resUrl) {
                resultImg.src = resUrl;
                resultImg.dataset.src = resUrl;
                resultImg.dataset.title = `${d.description || 'Laporan'} — Foto Hasil Pengerjaan`;
                resultWrap.classList.remove('d-none');
            } else {
                resultImg.src = '';
                resultWrap.classList.add('d-none');
            }

            if (reqUrl || resUrl) {
                imagesCol?.classList.remove('d-none');
            } else {
                imagesCol?.classList.add('d-none');
            }

            const assessWrap = document.getElementById('detailReqAssessmentWrap');
            if (d.interest) {
                const avg = ((Number(d.interest) + Number(d.responsibility) + Number(d.attitude)) / 3).toFixed(1);
                document.getElementById('detailReqAssessment').textContent =
                    `Rata-rata ${avg}/4 (Ketertarikan: ${d.interest}, Tanggung Jawab: ${d.responsibility}, Sikap: ${d.attitude})` +
                    (d.assessment_notes ? ` — "${d.assessment_notes}"` : '');
                assessWrap.classList.remove('d-none');
            } else {
                assessWrap.classList.add('d-none');
            }

            const gridEl = document.getElementById('detailReqTimelineGrid');
            if (gridEl) {
                gridEl.innerHTML = window.AstoLiveSync.renderTimestampGridHtml(d);
            }
        }

        function renderEmptyState() {
            const cols = opts.colspan || 7;
            return mode === 'report'
                ? `<tr class="no-data-row"><td colspan="${cols}" class="text-center py-5 text-muted"><i class="fas fa-folder-open d-block mb-3" style="font-size: 2.2rem; opacity: 0.3;"></i><div class="fw-semibold">Belum Ada Rekap Laporan</div></td></tr>`
                : `<tr class="no-data-row"><td colspan="${cols}" class="text-center py-5 text-muted"><i class="fas fa-folder-open d-block mb-3" style="font-size: 2.2rem; opacity: 0.3;"></i><div class="fw-semibold">Belum Ada Data Laporan Fabrikasi</div><small class="text-muted">Klik tombol "Tambah Laporan" untuk membuat data baru.</small></td></tr>`;
        }

        function applyLiveUpdate(payload, meta) {
            const rows = payload.data || [];
            if (payload.stats && typeof opts.onStatsUpdate === 'function') {
                opts.onStatsUpdate(payload.stats, payload.chart || null);
            }

            if (rows.length === 0) {
                tbody.innerHTML = renderEmptyState();
            } else {
                tbody.innerHTML = rows.map((r, idx) => buildRowHtml(r, idx, meta.changedIds.has(String(r.id)))).join('');
            }
            tableManager.refreshRows();

            // Refresh open detail modal seamlessly if viewing an updated record
            const detailModalEl = document.getElementById('adminDetailModal');
            if (activeDetailId && detailModalEl && detailModalEl.classList.contains('show')) {
                const updatedRow = rows.find((r) => String(r.id) === String(activeDetailId));
                if (updatedRow && meta.changedIds.has(String(activeDetailId))) {
                    fillDetailModal(updatedRow);
                    window.AstoLiveSync.loadRequestHistory({
                        baseUrl,
                        id: activeDetailId,
                        containerEl: document.getElementById('detailReqAuditLogs'),
                    });
                }
            }
        }

        // Start real-time sync engine
        if (window.AstoLiveSync) {
            liveSync = window.AstoLiveSync.create({
                baseUrl,
                intervalMs: 3000,
                indicatorSelector: opts.liveIndicatorSelector || '#adminLiveSyncPill',
                onUpdate: applyLiveUpdate,
            });
        }

        // Clear activeDetailId when modal closes
        document.getElementById('adminDetailModal')?.addEventListener('hidden.bs.modal', function () {
            activeDetailId = null;
        });

        // Reset add form previews cleanly when modal opens
        document.getElementById('addReportModal')?.addEventListener('show.bs.modal', function () {
            const form = document.getElementById('addReportForm');
            form?.classList.remove('was-validated');
        });

        // Load recent CRUD history modal (including DELETE timestamps)
        async function loadRecentCrudHistory() {
            const listEl = document.getElementById('crudHistoryModalList');
            if (!listEl) return;
            listEl.innerHTML = '<div class="small text-muted py-2"><span class="spinner-border spinner-border-sm me-2"></span>Memuat riwayat CRUD...</div>';
            try {
                const fd = new FormData();
                fd.append('action', 'recent_logs');
                const res = await fetch(`${baseUrl}/ajax/request_history`, { method: 'POST', body: fd });
                const json = await res.json();
                if (json.status === 'success') {
                    listEl.innerHTML = window.AstoLiveSync.renderAuditLogsHtml(json.data || []);
                } else {
                    listEl.innerHTML = `<div class="small text-danger">${esc(json.message || 'Gagal memuat riwayat.')}</div>`;
                }
            } catch (_) {
                listEl.innerHTML = '<div class="small text-danger">Gagal terhubung ke server.</div>';
            }
        }

        document.querySelectorAll('.btn-open-crud-history').forEach((btn) => {
            btn.addEventListener('click', function () {
                loadRecentCrudHistory();
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('crudHistoryModal')).show();
            });
        });
        document.getElementById('btnRefreshCrudHistory')?.addEventListener('click', loadRecentCrudHistory);

        async function readJsonSafe(res) {
            const raw = await res.text();
            try {
                return JSON.parse(raw);
            } catch (_) {
                console.error('ASTO non-JSON response', res.status, raw.slice(0, 300));
                return {
                    status: 'error',
                    message: res.status === 401
                        ? 'Sesi berakhir. Silakan muat ulang halaman dan login kembali.'
                        : (res.status === 403
                            ? 'Akses ditolak atau token keamanan tidak valid. Muat ulang halaman.'
                            : `Respons server tidak valid (HTTP ${res.status}). Periksa error log hosting.`),
                };
            }
        }

        function patchSingleRowInDom(rowData) {
            if (!rowData || !rowData.id) return;
            const existingTr = tbody.querySelector(`tr[data-id="${rowData.id}"]`);
            if (!existingTr) return;
            const rowNumEl = existingTr.querySelector('.row-number');
            const idx = rowNumEl ? Math.max(0, Number(rowNumEl.textContent) - 1) : 0;
            const tmp = document.createElement('tbody');
            tmp.innerHTML = buildRowHtml(rowData, idx, true);
            const newTr = tmp.firstElementChild;
            if (!newTr) return;

            const oldCb = existingTr.querySelector('input[type="checkbox"]');
            const newCb = newTr.querySelector('input[type="checkbox"]');
            if (oldCb && newCb && oldCb.checked) {
                newCb.checked = true;
                newTr.classList.add('row-selected');
            }
            existingTr.replaceWith(newTr);
            tableManager.refreshRows();
        }

        // Helper for AJAX submit with validation, loading, toast, immediate row update, and live sync
        async function submitAjaxForm(form, actionName, modalId, confirmOpts = null) {
            if (!AstoUI.validateForm(form)) return;
            if (confirmOpts) {
                const ok = await AstoUI.confirm(confirmOpts);
                if (!ok) return;
            }

            const btn = form.querySelector('button[type="submit"]');
            AstoUI.setButtonLoading(btn, true, 'Menyimpan...');

            try {
                const fd = new FormData(form);
                if (actionName) fd.set('action', actionName);

                const res = await fetch(`${baseUrl}/ajax/manage_requests`, { method: 'POST', body: fd });
                const result = await readJsonSafe(res);

                if (res.ok && result.status === 'success') {
                    window.bootstrap.Modal.getInstance(document.getElementById(modalId))?.hide();
                    if (actionName === 'add') {
                        const prevMonth = form.querySelector('#addMonth')?.value || '';
                        form.reset();
                        form.classList.remove('was-validated');
                        if (prevMonth && form.querySelector('#addMonth')) form.querySelector('#addMonth').value = prevMonth;
                        document.getElementById('addFotoPreviewWrap')?.classList.add('d-none');
                        document.getElementById('addResultFotoPreviewWrap')?.classList.add('d-none');
                    }
                    if (result.data) {
                        if (actionName === 'add') {
                            const emptyRow = tbody.querySelector('.no-data-row');
                            if (emptyRow) emptyRow.remove();
                            const tmp = document.createElement('tbody');
                            tmp.innerHTML = buildRowHtml(result.data, 0, true);
                            if (tmp.firstElementChild) {
                                tbody.insertBefore(tmp.firstElementChild, tbody.firstChild);
                                tableManager.refreshRows();
                            }
                        } else {
                            patchSingleRowInDom(result.data);
                        }
                    }
                    AstoUI.toast('success', result.message || 'Berhasil disimpan.');
                    if (liveSync) {
                        liveSync.broadcastChange({ action: actionName, id: result.data?.id || null });
                        liveSync.syncNow(true);
                    }
                } else {
                    AstoUI.toast('error', result.message || 'Gagal menyimpan data.');
                }
            } catch (err) {
                console.error('ASTO submitAjaxForm error:', err);
                AstoUI.toast('error', 'Terjadi kesalahan koneksi ke server.');
            } finally {
                AstoUI.setButtonLoading(btn, false);
            }
        }

        // Row button delegations
        tbody.addEventListener('click', async function (e) {
            const detailBtn = e.target.closest('.admin-detail-btn');
            if (detailBtn) {
                const id = detailBtn.dataset.id;
                AstoUI.showLoading('Memuat Detail...', 'Mengambil informasi laporan & riwayat waktu.');
                try {
                    const fd = new FormData();
                    fd.append('action', 'get_detail');
                    fd.append('id', id);
                    const res = await fetch(`${baseUrl}/ajax/manage_requests`, { method: 'POST', body: fd });
                    const json = await res.json();
                    AstoUI.closeLoading();
                    if (json.status === 'success' && json.data) {
                        fillDetailModal(json.data);
                        window.bootstrap.Modal.getOrCreateInstance(document.getElementById('adminDetailModal')).show();
                        window.AstoLiveSync.loadRequestHistory({
                            baseUrl,
                            id,
                            containerEl: document.getElementById('detailReqAuditLogs'),
                        });
                    } else {
                        AstoUI.toast('error', json.message || 'Gagal memuat detail.');
                    }
                } catch (_) {
                    AstoUI.closeLoading();
                    AstoUI.toast('error', 'Gagal terhubung ke server.');
                }
                return;
            }

            const statusBtn = e.target.closest('.update-status-btn');
            if (statusBtn) {
                document.getElementById('statusReportId').value = statusBtn.dataset.id || '';
                document.getElementById('statusReportDesc').textContent = statusBtn.dataset.desc || '-';
                document.getElementById('statusSelect').value = statusBtn.dataset.status || 'Diajukan';
                document.getElementById('statusRemark').value = statusBtn.dataset.remark || '';
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('updateStatusModal')).show();
                return;
            }

            const assignBtn = e.target.closest('.assign-welder-btn');
            if (assignBtn) {
                document.getElementById('assignReportId').value = assignBtn.dataset.id || '';
                document.getElementById('assignReportDesc').textContent = assignBtn.dataset.desc || '-';
                document.getElementById('welderSelect').value = assignBtn.dataset.welderId || '';
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('assignWelderModal')).show();
                return;
            }

            const editBtn = e.target.closest('.edit-report-btn');
            if (editBtn) {
                document.getElementById('editReportId').value = editBtn.dataset.id || '';
                document.getElementById('editMonth').value = editBtn.dataset.month || '';
                document.getElementById('editQty').value = editBtn.dataset.qty || 1;
                document.getElementById('editStatus').value = editBtn.dataset.status || 'Draft';
                document.getElementById('editWelderId').value = editBtn.dataset.welderId || '';
                document.getElementById('editDescription').value = editBtn.dataset.desc || '';
                document.getElementById('editKeperluan').value = editBtn.dataset.keperluan || '';
                document.getElementById('editLokasi').value = editBtn.dataset.lokasi || '';
                document.getElementById('editRemark').value = editBtn.dataset.remark || '';

                const createdEl = document.getElementById('editCreatedAtDisplay');
                const updatedEl = document.getElementById('editUpdatedAtDisplay');
                if (createdEl) createdEl.textContent = editBtn.dataset.createdAtFull || '-';
                if (updatedEl) updatedEl.textContent = editBtn.dataset.updatedAtFull || '-';

                setModalImageState({
                    inputId: 'editFoto',
                    previewId: 'editFotoPreview',
                    wrapId: 'editFotoPreviewWrap',
                    removeWrapId: 'editRemovePhotoWrap',
                    removeCheckId: 'editRemovePhoto',
                    existingUrl: editBtn.dataset.photo || '',
                });
                setModalImageState({
                    inputId: 'editResultFoto',
                    previewId: 'editResultFotoPreview',
                    wrapId: 'editResultFotoPreviewWrap',
                    removeWrapId: 'editRemoveResultPhotoWrap',
                    removeCheckId: 'editRemoveResultPhoto',
                    existingUrl: editBtn.dataset.resultPhoto || '',
                });

                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('editReportModal')).show();
                return;
            }

            const photoBtn = e.target.closest('.photo-report-btn');
            if (photoBtn) {
                document.getElementById('photoReportId').value = photoBtn.dataset.id || '';
                const descEl = document.getElementById('photoReportDesc');
                if (descEl) descEl.textContent = photoBtn.dataset.desc || `REP-${String(photoBtn.dataset.id || 0).padStart(5, '0')}`;

                setModalImageState({
                    inputId: 'photoFile',
                    previewId: 'photoFilePreview',
                    wrapId: 'photoFilePreviewWrap',
                    removeWrapId: 'photoRemoveReqWrap',
                    removeCheckId: 'photoRemoveReq',
                    emptyNoteId: 'photoFileEmptyNote',
                    existingUrl: photoBtn.dataset.photo || '',
                });
                setModalImageState({
                    inputId: 'photoResultFile',
                    previewId: 'photoResultFilePreview',
                    wrapId: 'photoResultFilePreviewWrap',
                    removeWrapId: 'photoRemoveResWrap',
                    removeCheckId: 'photoRemoveRes',
                    emptyNoteId: 'photoResultFileEmptyNote',
                    existingUrl: photoBtn.dataset.resultPhoto || '',
                });

                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('photoReportModal')).show();
                return;
            }

            const deleteBtn = e.target.closest('.delete-report-btn');
            if (deleteBtn) {
                const id = deleteBtn.dataset.id;
                const safeDesc = AstoUI.escapeHtml(deleteBtn.dataset.desc || `ID #${id}`);
                const confirmed = await AstoUI.confirm({
                    title: 'Hapus Laporan Ini?',
                    html: `Hapus laporan <b>${safeDesc}</b> secara permanen?<br><small class="text-muted">Waktu penghapusan akan tercatat otomatis di Riwayat CRUD.</small>`,
                    confirmText: 'Ya, Hapus!',
                    isDanger: true,
                });
                if (!confirmed) return;

                AstoUI.showLoading('Menghapus Laporan...', 'Mohon tunggu sebentar.');
                try {
                    const fd = new FormData();
                    fd.append('action', 'delete');
                    fd.append('id', id);
                    const res = await fetch(`${baseUrl}/ajax/manage_requests`, { method: 'POST', body: fd });
                    const result = await res.json();
                    AstoUI.closeLoading();
                    if (result.status === 'success') {
                        AstoUI.toast('success', result.message || 'Laporan dihapus.');
                        if (liveSync) {
                            await liveSync.syncNow(true);
                            liveSync.broadcastChange({ action: 'delete', id });
                        }
                    } else {
                        AstoUI.toast('error', result.message || 'Gagal menghapus laporan.');
                    }
                } catch (_) {
                    AstoUI.closeLoading();
                    AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
                }
            }
        });

        // Bulk delete
        const bulkDeleteBtn = document.querySelector(opts.bulkDeleteSelector);
        if (bulkDeleteBtn) {
            bulkDeleteBtn.addEventListener('click', async function () {
                const count = tableManager.selectedIds.size;
                if (count === 0) return;

                const confirmed = await AstoUI.confirm({
                    title: 'Hapus Data Terpilih?',
                    html: `Hapus <b>${count} laporan fabrikasi</b> yang dipilih secara permanen?<br><small class="text-muted">Waktu penghapusan akan tercatat otomatis di Riwayat CRUD.</small>`,
                    confirmText: `Ya, Hapus ${count} Data`,
                    isDanger: true,
                });
                if (!confirmed) return;

                AstoUI.showLoading('Menghapus Data Massal...', `Sedang menghapus ${count} laporan.`);
                try {
                    const fd = new FormData();
                    fd.append('action', 'bulk_delete');
                    tableManager.selectedIds.forEach((id) => fd.append('ids[]', id));
                    const res = await fetch(`${baseUrl}/ajax/manage_requests`, { method: 'POST', body: fd });
                    const result = await res.json();
                    AstoUI.closeLoading();
                    if (result.status === 'success') {
                        tableManager.clearSelection();
                        AstoUI.toast('success', result.message || `${count} laporan dihapus.`);
                        if (liveSync) {
                            await liveSync.syncNow(true);
                            liveSync.broadcastChange({ action: 'bulk_delete' });
                        }
                    } else {
                        AstoUI.toast('error', result.message || 'Gagal menghapus data terpilih.');
                    }
                } catch (_) {
                    AstoUI.closeLoading();
                    AstoUI.toast('error', 'Gagal terhubung ke server.');
                }
            });
        }

        // Bind modal AJAX forms
        document.getElementById('addReportForm')?.addEventListener('submit', function (e) {
            e.preventDefault();
            submitAjaxForm(this, 'add', 'addReportModal');
        });

        document.getElementById('editReportForm')?.addEventListener('submit', function (e) {
            e.preventDefault();
            submitAjaxForm(this, 'edit', 'editReportModal', {
                title: 'Simpan Perubahan Laporan?',
                text: 'Data permohonan dan waktu pembaruan akan otomatis diperbarui di semua tampilan.',
                confirmText: 'Ya, Perbarui',
            });
        });

        document.getElementById('updateStatusForm')?.addEventListener('submit', function (e) {
            e.preventDefault();
            submitAjaxForm(this, 'update_status', 'updateStatusModal');
        });

        document.getElementById('assignWelderForm')?.addEventListener('submit', function (e) {
            e.preventDefault();
            submitAjaxForm(this, 'assign_welder', 'assignWelderModal');
        });

        document.getElementById('photoReportForm')?.addEventListener('submit', function (e) {
            e.preventDefault();
            const hasReqFile = document.getElementById('photoFile')?.files?.length > 0;
            const hasResFile = document.getElementById('photoResultFile')?.files?.length > 0;
            const removeReq = document.getElementById('photoRemoveReq')?.checked;
            const removeRes = document.getElementById('photoRemoveRes')?.checked;
            if (!hasReqFile && !hasResFile && !removeReq && !removeRes) {
                AstoUI.toast('warning', 'Pilih minimal satu foto untuk diunggah atau dihapus.');
                return;
            }
            submitAjaxForm(this, 'edit_foto', 'photoReportModal');
        });
    };
})(window, document);
