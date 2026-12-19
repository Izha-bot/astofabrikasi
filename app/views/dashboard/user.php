<?php
$requests = $requests ?? [];
$totalPermohonan = count($requests);
$totalPending = count(array_filter($requests, fn($r) => in_array($r['status'], ['Draft', 'Open', 'Diajukan', 'Diverifikasi'], true)));
$totalProses = count(array_filter($requests, fn($r) => in_array($r['status'], ['Ditugaskan', 'Dalam Proses'], true)));
$totalSelesai = count(array_filter($requests, fn($r) => in_array($r['status'], ['Selesai', 'Ditutup'], true)));
require_once dirname(__DIR__) . '/templates/request_thumbs.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="mb-1 fw-bold">Halo, <?= Security::e($_SESSION['nama'] ?? 'Pengguna') ?></h4>
        <p class="text-muted mb-0 small">Pantau status permohonan fabrikasi dan ajukan permintaan baru dengan mudah.</p>
    </div>
    <a href="<?= BASEURL ?>/dashboard/form" class="btn btn-primary">
        <i class="fas fa-plus-circle"></i> Permohonan Baru
    </a>
</div>

<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-clipboard-list"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= $totalPermohonan ?></span>
            <span class="stat-label">Total Permohonan Saya</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= $totalPending ?></span>
            <span class="stat-label">Menunggu Proses</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-cogs"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= $totalProses ?></span>
            <span class="stat-label">Sedang Dikerjakan</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-check-double"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= $totalSelesai ?></span>
            <span class="stat-label">Telah Selesai</span>
        </div>
    </div>
</div>

<div class="card-green">
    <div class="card-header flex-column flex-md-row align-items-start align-items-md-center gap-3">
        <div>
            <h5 class="card-title mb-1"><i class="fas fa-tasks"></i> Tabel Permohonan Saya</h5>
            <span class="text-muted small">Total <b id="userReqTotalCount"><?= $totalPermohonan ?></b> permohonan &bull; Klik foto untuk memperbesar</span>
        </div>
        <div class="position-relative" style="min-width: 215px;">
            <input type="text" class="form-control form-control-sm ps-4" id="searchUserPermohonan" placeholder="Cari permohonan..." style="border-radius: 8px;">
            <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" style="font-size: 0.78rem;"></i>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table" id="userRequestsTable" data-custom-pagination="true">
            <thead>
                <tr>
                    <th style="width: 55px;" class="ps-4">No</th>
                    <th>Foto &amp; Deskripsi</th>
                    <th>Bulan</th>
                    <th>Lokasi Area</th>
                    <th>Welder</th>
                    <th>Status</th>
                    <th class="text-center pe-4" style="min-width: 185px;">Tindakan</th>
                </tr>
            </thead>
            <tbody id="userRequestsTbody">
                <?php if (!empty($requests)): $no = 1; foreach ($requests as $req):
                    $st = $req['status'] ?? 'Draft';
                    $photoUrl = Security::imageUrlOrFallback($req['photo'] ?? '', '');
                    $resultPhotoUrl = Security::imageUrlOrFallback($req['result_photo'] ?? '', '');
                    $canEdit = Security::canUserEdit($st);
                ?>
                    <tr data-search-text="<?= Security::e(strtolower(($req['description'] ?? '') . ' ' . ($req['lokasi'] ?? '') . ' ' . ($req['month'] ?? '') . ' ' . $st)) ?>">
                        <td class="ps-4 text-muted fw-bold row-number"><?= $no++ ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <?= render_request_thumbs($photoUrl, $resultPhotoUrl, (string) ($req['description'] ?? ''), (string) ($req['lokasi'] ?? '')) ?>
                                <div class="d-flex flex-column" style="max-width: 240px;">
                                    <span class="fw-bold text-truncate" title="<?= Security::e($req['description'] ?? '') ?>">
                                        <?= Security::e($req['description'] ?? '') ?>
                                    </span>
                                    <span class="text-muted small">
                                        REQ-<?= str_pad((string) $req['id'], 4, '0', STR_PAD_LEFT) ?> &bull; Qty: <?= (int) ($req['qty'] ?? 1) ?>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td class="text-muted small">
                            <i class="far fa-calendar-alt me-1"></i><?= Security::e($req['month'] ?? '-') ?>
                        </td>
                        <td class="text-muted small">
                            <i class="fas fa-map-marker-alt me-1 text-danger"></i><?= Security::e($req['lokasi'] ?: '-') ?>
                        </td>
                        <td>
                            <?php if (!empty($req['welder_nama'])): ?>
                                <span class="badge bg-light border text-dark"><?= Security::e($req['welder_nama']) ?></span>
                            <?php else: ?>
                                <span class="text-muted small">Menunggu</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= Security::badgeClass($st) ?>"><?= Security::e($st) ?></span>
                        </td>
                        <td class="text-center pe-4">
                            <div class="d-inline-flex gap-1 flex-wrap justify-content-center">
                                <button type="button" class="btn btn-sm btn-outline-dark user-detail-btn"
                                    title="Lihat Detail"
                                    data-id="<?= (int) $req['id'] ?>"
                                    data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                    data-keperluan="<?= Security::e($req['keperluan'] ?? '') ?>"
                                    data-qty="<?= (int) ($req['qty'] ?? 1) ?>"
                                    data-status="<?= Security::e($st) ?>"
                                    data-month="<?= Security::e($req['month'] ?? '') ?>"
                                    data-location="<?= Security::e($req['lokasi'] ?? '') ?>"
                                    data-welder="<?= Security::e($req['welder_nama'] ?? 'Belum ditugaskan') ?>"
                                    data-remark="<?= Security::e($req['remark'] ?? '-') ?>"
                                    data-photo="<?= Security::e($photoUrl) ?>"
                                    data-result-photo="<?= Security::e($resultPhotoUrl) ?>">
                                    <i class="fas fa-eye"></i>
                                </button>

                                <a class="btn btn-sm btn-outline-danger"
                                    href="<?= BASEURL ?>/generate_pdf_users.php?id=<?= (int) $req['id'] ?>"
                                    target="_blank" rel="noopener" title="Unduh PDF">
                                    <i class="fas fa-file-pdf"></i>
                                </a>

                                <?php if ($canEdit): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary user-edit-btn"
                                        title="Edit Permohonan"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-month="<?= Security::e($req['month'] ?? '') ?>"
                                        data-qty="<?= (int) ($req['qty'] ?? 1) ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                        data-keperluan="<?= Security::e($req['keperluan'] ?? '') ?>"
                                        data-lokasi="<?= Security::e($req['lokasi'] ?? '') ?>"
                                        data-photo="<?= Security::e($photoUrl) ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>

                                    <form action="<?= BASEURL ?>/dashboard" method="POST" class="d-inline mb-0 user-delete-form">
                                        <?= Security::field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $req['id'] ?>">
                                        <button type="button" class="btn btn-sm btn-outline-danger user-delete-btn"
                                            data-desc="<?= Security::e($req['description'] ?? '') ?>" title="Batalkan/Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($st === 'Selesai'): ?>
                                    <button type="button" class="btn btn-sm btn-warning text-dark rate-btn"
                                        title="Beri Penilaian Welder" data-bs-toggle="modal"
                                        data-bs-target="#ratingModal" data-id="<?= (int) $req['id'] ?>">
                                        <i class="fas fa-star"></i> Nilai
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr class="no-data-row">
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fas fa-file-contract d-block mb-3" style="font-size: 2.5rem; opacity: 0.3;"></i>
                            <div class="fw-semibold">Belum Ada Permohonan</div>
                            <p class="small mt-1 mb-0">Klik tombol "Permohonan Baru" untuk mengajukan pekerjaan fabrikasi.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="table-pagination-nav">
        <div class="table-pagination-info" id="userReqPaginationInfo">Menampilkan <b>0</b> entri</div>
        <ul class="custom-pagination" id="userReqPaginationList"></ul>
    </div>
</div>

<!-- Modal Detail Permohonan User -->
<div class="modal fade" id="userDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-file-invoice me-2 text-success"></i> Detail Permohonan <span id="uDetId" class="text-muted fs-6"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3 d-none" id="uDetImagesRow">
                    <div class="col-12 d-none" id="uDetPhotoWrap">
                        <span class="badge bg-light text-dark border mb-1"><i class="fas fa-clipboard-list text-primary me-1"></i> Foto Request</span>
                        <img src="" id="uDetPhoto" alt="Foto Request" class="w-100 rounded-3 border js-lightbox"
                             style="max-height: 200px; object-fit: cover;" title="Klik untuk memperbesar">
                    </div>
                    <div class="col-12 d-none" id="uDetResultPhotoWrap">
                        <span class="badge bg-light text-success border mb-1"><i class="fas fa-check-circle text-success me-1"></i> Foto Hasil Pengerjaan</span>
                        <img src="" id="uDetResultPhoto" alt="Foto Hasil Pengerjaan" class="w-100 rounded-3 border js-lightbox"
                             style="max-height: 200px; object-fit: cover;" title="Klik untuk memperbesar">
                    </div>
                </div>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted mb-2">Deskripsi</dt>
                    <dd class="col-sm-8 fw-semibold mb-2" id="uDetDesc">-</dd>
                    <dt class="col-sm-4 text-muted mb-2">Keperluan / Qty</dt>
                    <dd class="col-sm-8 mb-2"><span id="uDetKeperluan">-</span> (<span id="uDetQty">1</span> unit)</dd>
                    <dt class="col-sm-4 text-muted mb-2">Bulan</dt>
                    <dd class="col-sm-8 mb-2" id="uDetMonth">-</dd>
                    <dt class="col-sm-4 text-muted mb-2">Lokasi</dt>
                    <dd class="col-sm-8 mb-2" id="uDetLokasi">-</dd>
                    <dt class="col-sm-4 text-muted mb-2">Welder</dt>
                    <dd class="col-sm-8 mb-2" id="uDetWelder">-</dd>
                    <dt class="col-sm-4 text-muted mb-2">Catatan Admin/Welder</dt>
                    <dd class="col-sm-8 mb-2" id="uDetRemark">-</dd>
                    <dt class="col-sm-4 text-muted mb-0">Status</dt>
                    <dd class="col-sm-8 mb-0"><span class="badge bg-light text-dark border" id="uDetStatus">-</span></dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Permohonan User -->
<div class="modal fade" id="userEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-edit me-2 text-primary"></i> Edit Permohonan Saya</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="<?= BASEURL ?>/dashboard" method="POST" enctype="multipart/form-data" id="userEditForm" novalidate>
                <?= Security::field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="uEditId">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="uEditMonth">Bulan Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="uEditMonth" name="month" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="uEditQty">Kuantitas (Qty) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="uEditQty" name="qty" min="1" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="uEditDesc">Deskripsi Pekerjaan <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="uEditDesc" name="description" rows="3" required></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="uEditKeperluan">Keperluan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="uEditKeperluan" name="keperluan" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="uEditLokasi">Lokasi Pekerjaan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="uEditLokasi" name="lokasi" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="uEditPhoto">Ganti Foto Request (Opsional)</label>
                            <input type="file" class="form-control" id="uEditPhoto" name="photo" accept="image/jpeg,image/png,image/gif,image/webp">
                            <div class="image-preview-box d-none" id="uEditPhotoWrap">
                                <img src="" id="uEditPhotoPreview" alt="Preview" class="js-lightbox" data-title="Foto Request">
                                <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                            </div>
                            <div class="form-check mt-2 d-none" id="uEditRemovePhotoWrap">
                                <input class="form-check-input" type="checkbox" id="uEditRemovePhoto" name="remove_photo" value="1">
                                <label class="form-check-label small text-danger" for="uEditRemovePhoto">Hapus foto Request saat disimpan</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Rating -->
<div class="modal fade" id="ratingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-star me-2 text-warning"></i> Penilaian Kinerja Welder</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="<?= BASEURL ?>/dashboard" method="POST" id="ratingForm" data-validate="true" novalidate>
                <?= Security::field() ?>
                <div class="modal-body">
                    <input type="hidden" name="action" value="rate">
                    <input type="hidden" name="id" id="rating_request_id">
                    <p class="text-muted small mb-3">Berikan penilaian kinerja welder untuk pekerjaan ini (skala 1&ndash;4).</p>
                    <div class="mb-3">
                        <label class="form-label">Ketertarikan / Antusiasme Kerja <span class="text-danger">*</span></label>
                        <select class="form-select" name="interest" required>
                            <option value="">Pilih Nilai...</option>
                            <option value="4">4 - Sangat Baik</option>
                            <option value="3">3 - Baik</option>
                            <option value="2">2 - Cukup</option>
                            <option value="1">1 - Kurang</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggung Jawab <span class="text-danger">*</span></label>
                        <select class="form-select" name="responsibility" required>
                            <option value="">Pilih Nilai...</option>
                            <option value="4">4 - Sangat Baik</option>
                            <option value="3">3 - Baik</option>
                            <option value="2">2 - Cukup</option>
                            <option value="1">1 - Kurang</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Sikap / Keselamatan Kerja <span class="text-danger">*</span></label>
                        <select class="form-select" name="attitude" required>
                            <option value="">Pilih Nilai...</option>
                            <option value="4">4 - Sangat Baik</option>
                            <option value="3">3 - Baik</option>
                            <option value="2">2 - Cukup</option>
                            <option value="1">1 - Kurang</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Catatan Tambahan</label>
                        <textarea class="form-control" name="notes" rows="3" placeholder="Masukkan komentar terkait hasil pengerjaan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Nanti Saja</button>
                    <button type="submit" class="btn btn-primary" data-loading-text="Menyimpan...">Simpan Penilaian</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('userRequestsTbody');

    new AstoTableManager({
        tbody: '#userRequestsTbody',
        searchInput: '#searchUserPermohonan',
        paginationList: '#userReqPaginationList',
        paginationInfo: '#userReqPaginationInfo',
        totalCountEl: '#userReqTotalCount',
        colspan: 7,
        rowsPerPage: 10
    });

    AstoUI.bindImagePreview('#uEditPhoto', '#uEditPhotoPreview', '#uEditPhotoWrap');

    tbody.addEventListener('click', async function (e) {
        const detBtn = e.target.closest('.user-detail-btn');
        if (detBtn) {
            document.getElementById('uDetId').textContent = '#REQ-' + String(detBtn.dataset.id || 0).padStart(4, '0');
            document.getElementById('uDetDesc').textContent = detBtn.dataset.desc || '-';
            document.getElementById('uDetKeperluan').textContent = detBtn.dataset.keperluan || '-';
            document.getElementById('uDetQty').textContent = detBtn.dataset.qty || '1';
            document.getElementById('uDetMonth').textContent = detBtn.dataset.month || '-';
            document.getElementById('uDetLokasi').textContent = detBtn.dataset.location || '-';
            document.getElementById('uDetWelder').textContent = detBtn.dataset.welder || 'Belum ditugaskan';
            document.getElementById('uDetRemark').textContent = detBtn.dataset.remark || '-';
            document.getElementById('uDetStatus').textContent = detBtn.dataset.status || '-';

            const imgRow = document.getElementById('uDetImagesRow');
            const pWrap = document.getElementById('uDetPhotoWrap');
            const pImg = document.getElementById('uDetPhoto');
            const rWrap = document.getElementById('uDetResultPhotoWrap');
            const rImg = document.getElementById('uDetResultPhoto');
            const reqUrl = detBtn.dataset.photo || '';
            const resUrl = detBtn.dataset.resultPhoto || '';

            if (reqUrl) {
                pImg.src = reqUrl;
                pImg.dataset.src = reqUrl;
                pImg.dataset.title = `${detBtn.dataset.desc || 'Permohonan'} — Foto Request`;
                pWrap.classList.remove('d-none');
                pWrap.className = resUrl ? 'col-6' : 'col-12';
            } else {
                pImg.src = '';
                pWrap.classList.add('d-none');
            }

            if (resUrl) {
                rImg.src = resUrl;
                rImg.dataset.src = resUrl;
                rImg.dataset.title = `${detBtn.dataset.desc || 'Permohonan'} — Foto Hasil Pengerjaan`;
                rWrap.classList.remove('d-none');
                rWrap.className = reqUrl ? 'col-6' : 'col-12';
            } else {
                rImg.src = '';
                rWrap.classList.add('d-none');
            }

            if (reqUrl || resUrl) {
                imgRow.classList.remove('d-none');
            } else {
                imgRow.classList.add('d-none');
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('userDetailModal')).show();
            return;
        }

        const editBtn = e.target.closest('.user-edit-btn');
        if (editBtn) {
            document.getElementById('uEditId').value = editBtn.dataset.id || '';
            document.getElementById('uEditMonth').value = editBtn.dataset.month || '';
            document.getElementById('uEditQty').value = editBtn.dataset.qty || 1;
            document.getElementById('uEditDesc').value = editBtn.dataset.desc || '';
            document.getElementById('uEditKeperluan').value = editBtn.dataset.keperluan || '';
            document.getElementById('uEditLokasi').value = editBtn.dataset.lokasi || '';
            const uPhotoInput = document.getElementById('uEditPhoto');
            const uRemWrap = document.getElementById('uEditRemovePhotoWrap');
            const uRemCheck = document.getElementById('uEditRemovePhoto');
            if (uPhotoInput) uPhotoInput.value = '';
            if (uRemCheck) uRemCheck.checked = false;

            const pWrap = document.getElementById('uEditPhotoWrap');
            const pImg = document.getElementById('uEditPhotoPreview');
            if (editBtn.dataset.photo) {
                pImg.src = editBtn.dataset.photo;
                pImg.dataset.src = editBtn.dataset.photo;
                pImg.dataset.existingSrc = editBtn.dataset.photo;
                pImg.dataset.hasExisting = '1';
                pWrap.classList.remove('d-none');
                uRemWrap?.classList.remove('d-none');
            } else {
                pImg.src = '';
                delete pImg.dataset.existingSrc;
                delete pImg.dataset.hasExisting;
                pWrap.classList.add('d-none');
                uRemWrap?.classList.add('d-none');
            }
            if (uPhotoInput && uRemCheck && !uPhotoInput.dataset.removeSyncBound) {
                uPhotoInput.dataset.removeSyncBound = '1';
                uPhotoInput.addEventListener('change', function () {
                    if (this.files && this.files.length > 0) uRemCheck.checked = false;
                });
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('userEditModal')).show();
            return;
        }

        const delBtn = e.target.closest('.user-delete-btn');
        if (delBtn) {
            const form = delBtn.closest('.user-delete-form');
            const ok = await AstoUI.confirm({
                title: 'Batalkan Permohonan?',
                html: `Hapus permohonan <b>${AstoUI.escapeHtml(delBtn.dataset.desc || '')}</b> secara permanen?`,
                confirmText: 'Ya, Hapus!',
                isDanger: true
            });
            if (ok && form) {
                AstoUI.showLoading('Menghapus Permohonan...');
                form.submit();
            }
            return;
        }

        const rateBtn = e.target.closest('.rate-btn');
        if (rateBtn) {
            document.getElementById('rating_request_id').value = rateBtn.dataset.id || '';
        }
    });

    document.getElementById('userEditForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!AstoUI.validateForm(this)) return;
        const ok = await AstoUI.confirm({
            title: 'Simpan Perubahan Permohonan?',
            text: 'Data permohonan Anda akan diperbarui.',
            confirmText: 'Ya, Simpan'
        });
        if (!ok) return;
        AstoUI.showLoading('Menyimpan Perubahan...');
        this.submit();
    });
});
</script>
