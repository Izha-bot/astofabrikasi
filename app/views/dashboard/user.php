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
            <span class="stat-value" id="userStatTotal"><?= $totalPermohonan ?></span>
            <span class="stat-label">Total Permohonan Saya</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="userStatPending"><?= $totalPending ?></span>
            <span class="stat-label">Menunggu Proses</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-cogs"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="userStatProses"><?= $totalProses ?></span>
            <span class="stat-label">Sedang Dikerjakan</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-check-double"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="userStatSelesai"><?= $totalSelesai ?></span>
            <span class="stat-label">Telah Selesai</span>
        </div>
    </div>
</div>

<div class="card-green">
    <div class="card-header flex-column flex-md-row align-items-start align-items-md-center gap-3">
        <div>
            <h5 class="card-title mb-1"><i class="fas fa-tasks"></i> Tabel Permohonan Saya</h5>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small">Total <b id="userReqTotalCount"><?= $totalPermohonan ?></b> permohonan</span>
                <span class="live-sync-pill" id="userLiveSyncPill" title="Status & data otomatis diperbarui tanpa refresh">
                    <span class="live-sync-dot"></span>
                    <span class="live-sync-text">Live • <?= Security::formatDateTime(Security::nowDateTime(), '-', true) ?></span>
                </span>
            </div>
        </div>
        <div class="table-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" class="form-control" id="searchUserPermohonan" placeholder="Cari permohonan...">
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-compact" id="userRequestsTable" data-custom-pagination="true">
            <thead>
                <tr>
                    <th class="col-no">No</th>
                    <th class="col-report">Permohonan &amp; Area</th>
                    <th class="col-time" title="D = Dibuat, U = Diperbarui (WIB)">Waktu (D / U)</th>
                    <th class="col-welder">Welder</th>
                    <th class="col-status">Status</th>
                    <th class="col-actions">Aksi</th>
                </tr>
            </thead>
            <tbody id="userRequestsTbody">
                <?php if (!empty($requests)): $no = 1; foreach ($requests as $req):
                    $st = $req['status'] ?? 'Draft';
                    $photoUrl = Security::imageUrlOrFallback($req['photo'] ?? '', '');
                    $resultPhotoUrl = Security::imageUrlOrFallback($req['result_photo'] ?? '', '');
                    $canEdit = Security::canUserEdit($st);
                    $createdFmt = Security::formatDateTime($req['created_at'] ?? null);
                    $updatedFmt = Security::formatDateTime($req['updated_at'] ?? ($req['created_at'] ?? null));
                    $statusUpdFmt = Security::formatDateTime($req['status_updated_at'] ?? ($req['updated_at'] ?? ($req['created_at'] ?? null)));
                ?>
                    <tr data-id="<?= (int) $req['id'] ?>"
                        data-search-text="<?= Security::e(strtolower(($req['description'] ?? '') . ' ' . ($req['lokasi'] ?? '') . ' ' . ($req['month'] ?? '') . ' ' . $st . ' REQ-' . str_pad((string) $req['id'], 4, '0', STR_PAD_LEFT))) ?>">
                        <td class="col-no text-muted fw-semibold row-number"><?= $no++ ?></td>
                        <td class="col-report">
                            <div class="report-cell">
                                <?= render_request_thumbs($photoUrl, $resultPhotoUrl, (string) ($req['description'] ?? ''), (string) ($req['lokasi'] ?? '')) ?>
                                <div class="report-cell-body">
                                    <span class="report-title" title="<?= Security::e($req['description'] ?? '') ?>">
                                        <?= Security::e($req['description'] ?? '') ?>
                                    </span>
                                    <div class="report-meta">
                                        <span class="report-meta-code">REQ-<?= str_pad((string) $req['id'], 4, '0', STR_PAD_LEFT) ?></span>
                                        <span class="report-meta-qty">Qty: <?= (int) ($req['qty'] ?? 1) ?></span>
                                        <span class="report-meta-loc" title="<?= Security::e($req['lokasi'] ?: '-') ?>">
                                            <i class="fas fa-map-marker-alt text-danger"></i><?= Security::e($req['lokasi'] ?: '-') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="col-time">
                            <div class="timestamp-stack" title="Dibuat: <?= Security::e($createdFmt) ?> WIB | Diperbarui: <?= Security::e($updatedFmt) ?> WIB | Periode: <?= Security::e($req['month'] ?? '-') ?>">
                                <span class="ts-row ts-primary"><span class="ts-badge is-create" title="Dibuat">D</span><?= $createdFmt ?></span>
                                <span class="ts-row ts-secondary"><span class="ts-badge is-update" title="Diperbarui">U</span><?= $updatedFmt ?></span>
                            </div>
                        </td>
                        <td class="col-welder">
                            <?php if (!empty($req['welder_nama'])): ?>
                                <span class="welder-pill" title="<?= Security::e($req['welder_nama']) ?>">
                                    <i class="fas fa-hard-hat text-warning"></i><span class="text-truncate"><?= Security::e($req['welder_nama']) ?></span>
                                </span>
                            <?php else: ?>
                                <span class="welder-pill is-muted">Menunggu</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-status">
                            <div class="status-cell">
                                <span class="badge <?= Security::badgeClass($st) ?>"><?= Security::e($st) ?></span>
                                <span class="status-time" title="Update status: <?= Security::e($statusUpdFmt) ?> WIB">
                                    <i class="far fa-clock me-1"></i><?= $statusUpdFmt ?>
                                </span>
                            </div>
                        </td>
                        <td class="col-actions">
                            <div class="action-group">
                                <button type="button" class="btn btn-outline-dark btn-icon-sq user-detail-btn"
                                    title="Lihat Detail &amp; Riwayat"
                                    data-id="<?= (int) $req['id'] ?>">
                                    <i class="fas fa-eye"></i>
                                </button>

                                <a class="btn btn-outline-danger btn-icon-sq"
                                    href="<?= BASEURL ?>/generate_pdf_users.php?id=<?= (int) $req['id'] ?>"
                                    target="_blank" rel="noopener" title="Unduh PDF">
                                    <i class="fas fa-file-pdf"></i>
                                </a>

                                <?php if ($canEdit): ?>
                                    <button type="button" class="btn btn-outline-primary btn-icon-sq user-edit-btn"
                                        title="Edit Permohonan"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-month="<?= Security::e($req['month'] ?? '') ?>"
                                        data-qty="<?= (int) ($req['qty'] ?? 1) ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                        data-keperluan="<?= Security::e($req['keperluan'] ?? '') ?>"
                                        data-lokasi="<?= Security::e($req['lokasi'] ?? '') ?>"
                                        data-photo="<?= Security::e($photoUrl) ?>"
                                        data-created-at-full="<?= Security::e(Security::formatDateTime($req['created_at'] ?? null, '-', true)) ?>"
                                        data-updated-at-full="<?= Security::e(Security::formatDateTime($req['updated_at'] ?? ($req['created_at'] ?? null), '-', true)) ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>

                                    <button type="button" class="btn btn-outline-danger btn-icon-sq user-delete-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>" title="Batalkan/Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>

                                <?php if ($st === 'Selesai'): ?>
                                    <button type="button" class="btn btn-warning text-dark btn-action-label rate-btn"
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
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="fas fa-file-contract d-block mb-3" style="font-size: 2.2rem; opacity: 0.3;"></i>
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
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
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

                <hr class="my-3">
                <div class="mb-3">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">
                        <i class="far fa-clock me-1 text-success"></i> Timeline Waktu Otomatis (WIB)
                    </h6>
                    <div class="ts-grid" id="uDetTimelineGrid"></div>
                </div>
                <div>
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">
                        <i class="fas fa-history me-1 text-primary"></i> Riwayat Aktivitas &amp; Status
                    </h6>
                    <div class="audit-timeline" id="uDetAuditLogs">
                        <div class="small text-muted fst-italic">Memuat riwayat...</div>
                    </div>
                </div>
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
                    <div class="auto-time-banner mb-3">
                        <div>
                            <div class="small">Dibuat: <strong id="uEditCreatedAtDisplay">-</strong></div>
                            <div class="small">Terakhir diperbarui: <strong id="uEditUpdatedAtDisplay">-</strong></div>
                        </div>
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Update waktu otomatis</span>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="uEditMonth">Periode Bulan</label>
                            <input type="text" class="form-control" id="uEditMonth" name="month" placeholder="Otomatis jika kosong">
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
                    <div class="auto-time-banner mt-3">
                        <span><i class="far fa-clock me-1"></i> Waktu penutupan tercatat otomatis:</span>
                        <strong data-live-clock="true"><?= Security::formatDateTime(Security::nowDateTime(), '-', true) ?></strong>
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
    const baseUrl = '<?= BASEURL ?>';
    const tbody = document.getElementById('userRequestsTbody');
    const esc = (v) => AstoUI.escapeHtml(v);
    let activeDetailId = null;
    let liveSync = null;

    const tableManager = new AstoTableManager({
        tbody: '#userRequestsTbody',
        searchInput: '#searchUserPermohonan',
        paginationList: '#userReqPaginationList',
        paginationInfo: '#userReqPaginationInfo',
        totalCountEl: '#userReqTotalCount',
        colspan: 6,
        rowsPerPage: 10
    });

    AstoUI.bindImagePreview('#uEditPhoto', '#uEditPhotoPreview', '#uEditPhotoWrap');

    function buildUserRowHtml(req, idx, isHighlighted) {
        const st = req.status || 'Draft';
        const photoUrl = req.photo_url || '';
        const resUrl = req.result_photo_url || '';
        const thumbs = window.AstoLiveSync.renderThumbsHtml(photoUrl, resUrl, req.description || '', req.lokasi || '');
        const searchText = [req.description, req.lokasi, req.month, st, req.code_user].filter(Boolean).join(' ').toLowerCase();
        const welderHtml = req.welder_nama
            ? `<span class="welder-pill" title="${esc(req.welder_nama)}"><i class="fas fa-hard-hat text-warning"></i><span class="text-truncate">${esc(req.welder_nama)}</span></span>`
            : `<span class="welder-pill is-muted">Menunggu</span>`;
        const editBtns = req.can_user_edit ? `
            <button type="button" class="btn btn-outline-primary btn-icon-sq user-edit-btn"
                title="Edit Permohonan"
                data-id="${req.id}"
                data-month="${esc(req.month || '')}"
                data-qty="${req.qty || 1}"
                data-desc="${esc(req.description || '')}"
                data-keperluan="${esc(req.keperluan || '')}"
                data-lokasi="${esc(req.lokasi || '')}"
                data-photo="${esc(photoUrl)}"
                data-created-at-full="${esc(req.created_at_full || '-')}"
                data-updated-at-full="${esc(req.updated_at_full || '-')}">
                <i class="fas fa-edit"></i>
            </button>
            <button type="button" class="btn btn-outline-danger btn-icon-sq user-delete-btn"
                data-id="${req.id}"
                data-desc="${esc(req.description || '')}" title="Batalkan/Hapus">
                <i class="fas fa-trash"></i>
            </button>` : '';
        const rateBtn = st === 'Selesai' ? `
            <button type="button" class="btn btn-warning text-dark btn-action-label rate-btn"
                title="Beri Penilaian Welder" data-bs-toggle="modal"
                data-bs-target="#ratingModal" data-id="${req.id}">
                <i class="fas fa-star"></i> Nilai
            </button>` : '';

        return `
            <tr data-id="${req.id}" data-search-text="${esc(searchText)}" class="${isHighlighted ? 'row-just-updated' : ''}">
                <td class="col-no text-muted fw-semibold row-number">${idx + 1}</td>
                <td class="col-report">
                    <div class="report-cell">
                        ${thumbs}
                        <div class="report-cell-body">
                            <span class="report-title" title="${esc(req.description || '')}">${esc(req.description || '')}</span>
                            <div class="report-meta">
                                <span class="report-meta-code">${esc(req.code_user)}</span>
                                <span class="report-meta-qty">Qty: ${req.qty || 1}</span>
                                <span class="report-meta-loc" title="${esc(req.lokasi || '-')}"><i class="fas fa-map-marker-alt text-danger"></i>${esc(req.lokasi || '-')}</span>
                            </div>
                        </div>
                    </div>
                </td>
                <td class="col-time">${window.AstoLiveSync.renderTimeStackHtml(req)}</td>
                <td class="col-welder">${welderHtml}</td>
                <td class="col-status">
                    <div class="status-cell">
                        <span class="badge ${esc(req.badge_class || 'badge-draft')}">${esc(st)}</span>
                        <span class="status-time" title="Update status: ${esc(req.status_updated_at_full || req.updated_at_full || '-')}">
                            <i class="far fa-clock me-1"></i>${esc(req.status_updated_at_fmt || req.updated_at_fmt || '-')}
                        </span>
                    </div>
                </td>
                <td class="col-actions">
                    <div class="action-group">
                        <button type="button" class="btn btn-outline-dark btn-icon-sq user-detail-btn" title="Lihat Detail &amp; Riwayat" data-id="${req.id}">
                            <i class="fas fa-eye"></i>
                        </button>
                        <a class="btn btn-outline-danger btn-icon-sq" href="${esc(baseUrl)}/generate_pdf_users.php?id=${req.id}" target="_blank" rel="noopener" title="Unduh PDF">
                            <i class="fas fa-file-pdf"></i>
                        </a>
                        ${editBtns}
                        ${rateBtn}
                    </div>
                </td>
            </tr>`;
    }

    function fillUserDetailModal(d) {
        activeDetailId = String(d.id);
        document.getElementById('uDetId').textContent = '#' + (d.code_user || ('REQ-' + String(d.id || 0).padStart(4, '0')));
        document.getElementById('uDetDesc').textContent = d.description || '-';
        document.getElementById('uDetKeperluan').textContent = d.keperluan || '-';
        document.getElementById('uDetQty').textContent = d.qty || '1';
        document.getElementById('uDetMonth').textContent = d.month || '-';
        document.getElementById('uDetLokasi').textContent = d.lokasi || '-';
        document.getElementById('uDetWelder').textContent = d.welder_nama || 'Belum ditugaskan';
        document.getElementById('uDetRemark').textContent = d.remark || '-';

        const stEl = document.getElementById('uDetStatus');
        if (stEl) {
            stEl.textContent = d.status || '-';
            stEl.className = `badge ${d.badge_class || 'badge-draft'}`;
        }

        const imgRow = document.getElementById('uDetImagesRow');
        const pWrap = document.getElementById('uDetPhotoWrap');
        const pImg = document.getElementById('uDetPhoto');
        const rWrap = document.getElementById('uDetResultPhotoWrap');
        const rImg = document.getElementById('uDetResultPhoto');
        const reqUrl = d.photo_url || '';
        const resUrl = d.result_photo_url || '';

        if (reqUrl) {
            pImg.src = reqUrl;
            pImg.dataset.src = reqUrl;
            pImg.dataset.title = `${d.description || 'Permohonan'} — Foto Request`;
            pWrap.classList.remove('d-none');
            pWrap.className = resUrl ? 'col-6' : 'col-12';
        } else {
            pImg.src = '';
            pWrap.classList.add('d-none');
        }

        if (resUrl) {
            rImg.src = resUrl;
            rImg.dataset.src = resUrl;
            rImg.dataset.title = `${d.description || 'Permohonan'} — Foto Hasil Pengerjaan`;
            rWrap.classList.remove('d-none');
            rWrap.className = reqUrl ? 'col-6' : 'col-12';
        } else {
            rImg.src = '';
            rWrap.classList.add('d-none');
        }

        imgRow.classList.toggle('d-none', !(reqUrl || resUrl));
        const gridEl = document.getElementById('uDetTimelineGrid');
        if (gridEl) gridEl.innerHTML = window.AstoLiveSync.renderTimestampGridHtml(d);
    }

    if (window.AstoLiveSync) {
        liveSync = window.AstoLiveSync.create({
            baseUrl,
            intervalMs: 3000,
            indicatorSelector: '#userLiveSyncPill',
            onUpdate: function (payload, meta) {
                const rows = payload.data || [];
                const stats = payload.stats || {};
                const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = String(val ?? 0); };
                setTxt('userStatTotal', stats.total);
                setTxt('userStatPending', stats.menunggu);
                setTxt('userStatProses', stats.proses);
                setTxt('userStatSelesai', stats.selesai);

                if (rows.length === 0) {
                    tbody.innerHTML = `<tr class="no-data-row"><td colspan="6" class="text-center py-5 text-muted"><i class="fas fa-file-contract d-block mb-3" style="font-size: 2.2rem; opacity: 0.3;"></i><div class="fw-semibold">Belum Ada Permohonan</div><p class="small mt-1 mb-0">Klik tombol "Permohonan Baru" untuk mengajukan pekerjaan fabrikasi.</p></td></tr>`;
                } else {
                    tbody.innerHTML = rows.map((r, i) => buildUserRowHtml(r, i, meta.changedIds.has(String(r.id)))).join('');
                }
                tableManager.refreshRows();

                const modalEl = document.getElementById('userDetailModal');
                if (activeDetailId && modalEl && modalEl.classList.contains('show') && meta.changedIds.has(String(activeDetailId))) {
                    const updated = rows.find((r) => String(r.id) === String(activeDetailId));
                    if (updated) {
                        fillUserDetailModal(updated);
                        window.AstoLiveSync.loadRequestHistory({
                            baseUrl,
                            id: activeDetailId,
                            containerEl: document.getElementById('uDetAuditLogs'),
                        });
                    }
                }
            }
        });
    }

    document.getElementById('userDetailModal')?.addEventListener('hidden.bs.modal', function () {
        activeDetailId = null;
    });

    tbody.addEventListener('click', async function (e) {
        const detBtn = e.target.closest('.user-detail-btn');
        if (detBtn) {
            const id = detBtn.dataset.id;
            AstoUI.showLoading('Memuat Detail...', 'Mengambil data & riwayat waktu.');
            try {
                const fd = new FormData();
                fd.append('action', 'get_detail');
                fd.append('id', id);
                const res = await fetch(`${baseUrl}/ajax/user_requests`, { method: 'POST', body: fd });
                const json = await res.json();
                AstoUI.closeLoading();
                if (json.status === 'success' && json.data) {
                    fillUserDetailModal(json.data);
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('userDetailModal')).show();
                    window.AstoLiveSync.loadRequestHistory({
                        baseUrl,
                        id,
                        containerEl: document.getElementById('uDetAuditLogs'),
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

        const editBtn = e.target.closest('.user-edit-btn');
        if (editBtn) {
            document.getElementById('uEditId').value = editBtn.dataset.id || '';
            document.getElementById('uEditMonth').value = editBtn.dataset.month || '';
            document.getElementById('uEditQty').value = editBtn.dataset.qty || 1;
            document.getElementById('uEditDesc').value = editBtn.dataset.desc || '';
            document.getElementById('uEditKeperluan').value = editBtn.dataset.keperluan || '';
            document.getElementById('uEditLokasi').value = editBtn.dataset.lokasi || '';
            const cEl = document.getElementById('uEditCreatedAtDisplay');
            const uEl = document.getElementById('uEditUpdatedAtDisplay');
            if (cEl) cEl.textContent = editBtn.dataset.createdAtFull || '-';
            if (uEl) uEl.textContent = editBtn.dataset.updatedAtFull || '-';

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
            const id = delBtn.dataset.id;
            const ok = await AstoUI.confirm({
                title: 'Batalkan Permohonan?',
                html: `Hapus permohonan <b>${esc(delBtn.dataset.desc || '')}</b> secara permanen?`,
                confirmText: 'Ya, Hapus!',
                isDanger: true
            });
            if (!ok) return;
            AstoUI.showLoading('Menghapus Permohonan...');
            try {
                const fd = new FormData();
                fd.append('action', 'delete');
                fd.append('id', id);
                const res = await fetch(`${baseUrl}/ajax/user_requests`, { method: 'POST', body: fd });
                const json = await res.json();
                AstoUI.closeLoading();
                if (json.status === 'success') {
                    AstoUI.toast('success', json.message || 'Permohonan dihapus.');
                    if (liveSync) {
                        await liveSync.syncNow(true);
                        liveSync.broadcastChange({ action: 'delete', id });
                    }
                } else {
                    AstoUI.toast('error', json.message || 'Gagal menghapus permohonan.');
                }
            } catch (_) {
                AstoUI.closeLoading();
                AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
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
            text: 'Data permohonan dan waktu pembaruan akan otomatis diperbarui di semua tampilan.',
            confirmText: 'Ya, Simpan'
        });
        if (!ok) return;

        const submitBtn = this.querySelector('button[type="submit"]');
        AstoUI.setButtonLoading(submitBtn, true, 'Menyimpan...');
        try {
            const fd = new FormData(this);
            fd.set('action', 'update');
            const res = await fetch(`${baseUrl}/ajax/user_requests`, { method: 'POST', body: fd });
            const json = await res.json();
            if (json.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('userEditModal'))?.hide();
                AstoUI.toast('success', json.message || 'Permohonan diperbarui.');
                if (liveSync) {
                    await liveSync.syncNow(true);
                    liveSync.broadcastChange({ action: 'update' });
                }
            } else {
                AstoUI.toast('error', json.message || 'Gagal memperbarui permohonan.');
            }
        } catch (_) {
            AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
        } finally {
            AstoUI.setButtonLoading(submitBtn, false);
        }
    });

    document.getElementById('ratingForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();
        if (!AstoUI.validateForm(this)) return;
        const submitBtn = this.querySelector('button[type="submit"]');
        AstoUI.setButtonLoading(submitBtn, true, 'Menyimpan...');
        try {
            const fd = new FormData(this);
            fd.set('action', 'rate');
            const res = await fetch(`${baseUrl}/ajax/user_requests`, { method: 'POST', body: fd });
            const json = await res.json();
            if (json.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('ratingModal'))?.hide();
                this.reset();
                this.classList.remove('was-validated');
                AstoUI.toast('success', json.message || 'Penilaian disimpan & laporan ditutup.');
                if (liveSync) {
                    await liveSync.syncNow(true);
                    liveSync.broadcastChange({ action: 'rate' });
                }
            } else {
                AstoUI.toast('error', json.message || 'Gagal menyimpan penilaian.');
            }
        } catch (_) {
            AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
        } finally {
            AstoUI.setButtonLoading(submitBtn, false);
        }
    }, true);
});
</script>
