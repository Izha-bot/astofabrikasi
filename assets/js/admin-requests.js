/**
 * ASTO FABRIKASI - Shared Admin Fabrication Requests CRUD Controller
 * Digunakan oleh admin/dashboard.php dan admin/report.php
 */
(function (window, document) {
    'use strict';

    window.initAdminRequestsPage = function (opts) {
        const baseUrl = opts.baseUrl || '';
        const tbody = document.querySelector(opts.tbodySelector);
        if (!tbody) return;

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
            colspan: opts.colspan || 8,
            rowsPerPage: 10,
        });

        // Image previews for add/edit/photo modals
        AstoUI.bindImagePreview('#addFoto', '#addFotoPreview', '#addFotoPreviewWrap');
        AstoUI.bindImagePreview('#editFoto', '#editFotoPreview', '#editFotoPreviewWrap');
        AstoUI.bindImagePreview('#photoFile', '#photoFilePreview', '#photoFilePreviewWrap');

        // Helper for AJAX submit with validation, loading, and toast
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
                const result = await res.json();

                if (result.status === 'success') {
                    window.bootstrap.Modal.getInstance(document.getElementById(modalId))?.hide();
                    AstoUI.toast('success', result.message || 'Berhasil disimpan.');
                    setTimeout(() => window.location.reload(), 650);
                } else {
                    AstoUI.toast('error', result.message || 'Gagal menyimpan data.');
                }
            } catch (err) {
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
                AstoUI.showLoading('Memuat Detail...', 'Mengambil informasi laporan.');
                try {
                    const fd = new FormData();
                    fd.append('action', 'get_detail');
                    fd.append('id', id);
                    const res = await fetch(`${baseUrl}/ajax/manage_requests`, { method: 'POST', body: fd });
                    const json = await res.json();
                    AstoUI.closeLoading();
                    if (json.status === 'success' && json.data) {
                        const d = json.data;
                        document.getElementById('detailReqCode').textContent = `REP-${String(d.id).padStart(5, '0')}`;
                        document.getElementById('detailReqDesc').textContent = d.description || '-';
                        document.getElementById('detailReqUser').textContent = `${d.user_nama || '-'} (${d.request_by_knrp || '-'})`;
                        document.getElementById('detailReqMonth').textContent = d.month || '-';
                        document.getElementById('detailReqQty').textContent = `${d.qty || 1} unit`;
                        document.getElementById('detailReqKeperluan').textContent = d.keperluan || '-';
                        document.getElementById('detailReqLokasi').textContent = d.lokasi || '-';
                        document.getElementById('detailReqWelder').textContent = d.welder_nama || 'Belum ditugaskan';
                        document.getElementById('detailReqStatus').textContent = d.status || '-';
                        document.getElementById('detailReqRemark').textContent = d.remark || '-';

                        const photoWrap = document.getElementById('detailReqPhotoWrap');
                        const photoImg = document.getElementById('detailReqPhoto');
                        if (d.photo) {
                            const url = `${baseUrl}/${d.photo.replace(/^\/+/, '')}`;
                            photoImg.src = url;
                            photoImg.dataset.src = url;
                            photoImg.dataset.title = d.description || 'Foto Laporan';
                            photoWrap.classList.remove('d-none');
                        } else {
                            photoWrap.classList.add('d-none');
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

                        window.bootstrap.Modal.getOrCreateInstance(document.getElementById('adminDetailModal')).show();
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

                const editFotoInput = document.getElementById('editFoto');
                if (editFotoInput) editFotoInput.value = '';
                const previewWrap = document.getElementById('editFotoPreviewWrap');
                const previewImg = document.getElementById('editFotoPreview');
                if (editBtn.dataset.photo) {
                    previewImg.src = editBtn.dataset.photo;
                    previewImg.dataset.src = editBtn.dataset.photo;
                    previewImg.dataset.hasExisting = '1';
                    previewWrap.classList.remove('d-none');
                } else {
                    delete previewImg.dataset.hasExisting;
                    previewWrap.classList.add('d-none');
                }

                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('editReportModal')).show();
                return;
            }

            const photoBtn = e.target.closest('.photo-report-btn');
            if (photoBtn) {
                document.getElementById('photoReportId').value = photoBtn.dataset.id || '';
                const photoInput = document.getElementById('photoFile');
                if (photoInput) photoInput.value = '';
                document.getElementById('photoFilePreviewWrap')?.classList.add('d-none');
                window.bootstrap.Modal.getOrCreateInstance(document.getElementById('photoReportModal')).show();
                return;
            }

            const deleteBtn = e.target.closest('.delete-report-btn');
            if (deleteBtn) {
                const id = deleteBtn.dataset.id;
                const safeDesc = AstoUI.escapeHtml(deleteBtn.dataset.desc || `ID #${id}`);
                const confirmed = await AstoUI.confirm({
                    title: 'Hapus Laporan Ini?',
                    html: `Hapus laporan <b>${safeDesc}</b> secara permanen?`,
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
                        setTimeout(() => window.location.reload(), 650);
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
                    html: `Hapus <b>${count} laporan fabrikasi</b> yang dipilih secara permanen?`,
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
                        AstoUI.toast('success', result.message || `${count} laporan dihapus.`);
                        setTimeout(() => window.location.reload(), 700);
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
                text: 'Data permohonan akan diperbarui di sistem dan halaman terkait.',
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
            submitAjaxForm(this, 'edit_foto', 'photoReportModal');
        });
    };
})(window, document);
