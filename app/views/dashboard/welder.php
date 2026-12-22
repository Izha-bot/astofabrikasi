<?php
$requests = $requests ?? [];
$welder = $welder ?? null;
$totalTasks = count($requests);
$assignedCount = count(array_filter($requests, fn($r) => ($r['status'] ?? '') === 'Ditugaskan'));
$processCount = count(array_filter($requests, fn($r) => ($r['status'] ?? '') === 'Dalam Proses'));
$doneCount = count(array_filter($requests, fn($r) => in_array($r['status'] ?? '', ['Selesai', 'Ditutup'], true)));
require_once dirname(__DIR__) . '/templates/request_thumbs.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="mb-1 fw-bold">
            <i class="fas fa-hard-hat me-2 text-success"></i> Tugas Fabrikasi Saya
        </h4>
        <p class="text-muted mb-0 small">
            Welder: <strong><?= Security::e($welder['nama'] ?? ($_SESSION['nama'] ?? '-')) ?></strong>
            <?php if (!$welder): ?>
                <span class="badge bg-warning text-dark ms-2">Profil welder belum terhubung ke akun ini</span>
            <?php endif; ?>
        </p>
    </div>
</div>

<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-tasks"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="welderStatTotal"><?= $totalTasks ?></span>
            <span class="stat-label">Total Tugas</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-clipboard-check"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="welderStatAssigned"><?= $assignedCount ?></span>
            <span class="stat-label">Siap Dikerjakan</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-cogs"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="welderStatProcess"><?= $processCount ?></span>
            <span class="stat-label">Dalam Proses</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-check-double"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="welderStatDone"><?= $doneCount ?></span>
            <span class="stat-label">Selesai</span>
        </div>
    </div>
</div>

<div class="card-green">
    <div class="card-header flex-column flex-md-row align-items-start align-items-md-center gap-3">
        <div>
            <h5 class="card-title mb-1"><i class="fas fa-hard-hat"></i> Daftar Tugas Pengelasan</h5>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="text-muted small">Total <b id="welderTaskTotal"><?= $totalTasks ?></b> tugas</span>
                <span class="live-sync-pill" id="welderLiveSyncPill" title="Tugas & status otomatis diperbarui tanpa refresh">
                    <span class="live-sync-dot"></span>
                    <span class="live-sync-text">Live • <?= Security::formatDateTime(Security::nowDateTime(), '-', true) ?></span>
                </span>
            </div>
        </div>
        <div class="table-search-wrap">
            <i class="fas fa-search"></i>
            <input type="text" class="form-control" id="searchWelderTasks" placeholder="Cari tugas...">
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-compact" id="welderTasksTable" data-custom-pagination="true">
            <thead>
                <tr>
                    <th class="col-no">No</th>
                    <th class="col-report">Tugas &amp; Area</th>
                    <th class="col-reporter">Pelapor</th>
                    <th class="col-time" title="D = Dibuat, U = Diperbarui (WIB)">Waktu (D / U)</th>
                    <th class="col-status">Status</th>
                    <th class="col-actions">Aksi</th>
                </tr>
            </thead>
            <tbody id="welderTasksTbody">
                <?php if (!empty($requests)): $no = 1; foreach ($requests as $req):
                    $st = $req['status'] ?? '';
                    $photoUrl = Security::imageUrlOrFallback($req['photo'] ?? '', '');
                    $resultPhotoUrl = Security::imageUrlOrFallback($req['result_photo'] ?? '', '');
                    $createdFmt = Security::formatDateTime($req['created_at'] ?? null);
                    $updatedFmt = Security::formatDateTime($req['updated_at'] ?? ($req['created_at'] ?? null));
                    $statusUpdFmt = Security::formatDateTime($req['status_updated_at'] ?? ($req['updated_at'] ?? ($req['created_at'] ?? null)));
                ?>
                    <tr data-id="<?= (int) $req['id'] ?>"
                        data-search-text="<?= Security::e(strtolower(($req['description'] ?? '') . ' ' . ($req['user_nama'] ?? '') . ' ' . ($req['lokasi'] ?? '') . ' ' . $st . ' REQ-' . str_pad((string) $req['id'], 4, '0', STR_PAD_LEFT))) ?>">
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
                                        <span class="report-meta-loc" title="<?= Security::e($req['lokasi'] ?? '-') ?>">
                                            <i class="fas fa-map-marker-alt text-danger"></i><?= Security::e($req['lokasi'] ?? '-') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="col-reporter">
                            <span class="small fw-semibold text-truncate d-block" title="<?= Security::e($req['user_nama'] ?? '-') ?>">
                                <?= Security::e($req['user_nama'] ?? '-') ?>
                            </span>
                        </td>
                        <td class="col-time">
                            <div class="timestamp-stack" title="Dibuat: <?= Security::e($createdFmt) ?> WIB | Diperbarui: <?= Security::e($updatedFmt) ?> WIB | Periode: <?= Security::e($req['month'] ?? '-') ?>">
                                <span class="ts-row ts-primary"><span class="ts-badge is-create" title="Dibuat">D</span><?= $createdFmt ?></span>
                                <span class="ts-row ts-secondary"><span class="ts-badge is-update" title="Diperbarui">U</span><?= $updatedFmt ?></span>
                            </div>
                        </td>
                        <td class="col-status">
                            <div class="status-cell">
                                <span class="badge <?= Security::badgeClass($st) ?>"><?= Security::e($st ?: '-') ?></span>
                                <span class="status-time" title="Update status: <?= Security::e($statusUpdFmt) ?> WIB">
                                    <i class="far fa-clock me-1"></i><?= $statusUpdFmt ?>
                                </span>
                            </div>
                        </td>
                        <td class="col-actions">
                            <div class="action-group">
                                <button type="button" class="btn btn-outline-dark btn-icon-sq welder-detail-btn"
                                    data-id="<?= (int) $req['id'] ?>"
                                    title="Lihat Detail &amp; Riwayat">
                                    <i class="fas fa-eye"></i>
                                </button>

                                <?php if (in_array($st, ['Dalam Proses', 'Selesai'], true)): ?>
                                    <button type="button" class="btn btn-outline-secondary btn-icon-sq welder-photo-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                        data-result-photo="<?= Security::e($resultPhotoUrl) ?>"
                                        title="Upload / Kelola Foto Hasil Pengerjaan">
                                        <i class="fas fa-camera"></i>
                                    </button>
                                <?php endif; ?>

                                <?php if ($st === 'Ditugaskan'): ?>
                                    <button type="button" class="btn btn-primary btn-action-label welder-start-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>">
                                        <i class="fas fa-play"></i> Mulai
                                    </button>
                                <?php elseif ($st === 'Dalam Proses'): ?>
                                    <button type="button" class="btn btn-success btn-action-label welder-finish-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>">
                                        <i class="fas fa-check"></i> Selesai
                                    </button>
                                <?php else: ?>
                                    <span class="badge bg-light text-secondary border">Tuntas</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr class="no-data-row">
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="far fa-folder-open mb-3 d-block" style="font-size: 2.2rem; opacity: 0.3;"></i>
                            <div class="fw-semibold">Belum Ada Tugas Pengelasan</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="table-pagination-nav">
        <div class="table-pagination-info" id="welderTaskPaginationInfo">Menampilkan <b>0</b> entri</div>
        <ul class="custom-pagination" id="welderTaskPaginationList"></ul>
    </div>
</div>

<!-- Modal Detail Tugas Welder -->
<div class="modal fade" id="welderDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-hard-hat me-2 text-success"></i> Detail Tugas <span id="wDetId" class="text-muted fs-6"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-3 d-none" id="wDetImagesRow">
                    <div class="col-12 d-none" id="wDetPhotoWrap">
                        <span class="badge bg-light text-dark border mb-1"><i class="fas fa-clipboard-list text-primary me-1"></i> Foto Request</span>
                        <img src="" id="wDetPhoto" alt="Foto Request" class="w-100 rounded-3 border js-lightbox"
                            style="max-height: 200px; object-fit: cover;" title="Klik untuk memperbesar">
                    </div>
                    <div class="col-12 d-none" id="wDetResultPhotoWrap">
                        <span class="badge bg-light text-success border mb-1"><i class="fas fa-check-circle text-success me-1"></i> Foto Hasil Pengerjaan</span>
                        <img src="" id="wDetResultPhoto" alt="Foto Hasil Pengerjaan" class="w-100 rounded-3 border js-lightbox"
                            style="max-height: 200px; object-fit: cover;" title="Klik untuk memperbesar">
                    </div>
                </div>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted mb-2">Pelapor</dt>
                    <dd class="col-sm-8 fw-semibold mb-2" id="wDetUser">-</dd>
                    <dt class="col-sm-4 text-muted mb-2">Deskripsi</dt>
                    <dd class="col-sm-8 fw-semibold mb-2" id="wDetDesc">-</dd>
                    <dt class="col-sm-4 text-muted mb-2">Keperluan / Qty</dt>
                    <dd class="col-sm-8 mb-2"><span id="wDetKeperluan">-</span> (<span id="wDetQty">1</span> unit)</dd>
                    <dt class="col-sm-4 text-muted mb-2">Bulan</dt>
                    <dd class="col-sm-8 mb-2" id="wDetMonth">-</dd>
                    <dt class="col-sm-4 text-muted mb-2">Lokasi</dt>
                    <dd class="col-sm-8 mb-2" id="wDetLokasi">-</dd>
                    <dt class="col-sm-4 text-muted mb-2">Catatan</dt>
                    <dd class="col-sm-8 mb-2" id="wDetRemark">-</dd>
                    <dt class="col-sm-4 text-muted mb-0">Status</dt>
                    <dd class="col-sm-8 mb-0"><span class="badge bg-light text-dark border" id="wDetStatus">-</span></dd>
                </dl>

                <hr class="my-3">
                <div class="mb-3">
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">
                        <i class="far fa-clock me-1 text-success"></i> Timeline Waktu Otomatis (WIB)
                    </h6>
                    <div class="ts-grid" id="wDetTimelineGrid"></div>
                </div>
                <div>
                    <h6 class="fw-bold small text-uppercase text-muted mb-2">
                        <i class="fas fa-history me-1 text-primary"></i> Riwayat Aktivitas &amp; Status
                    </h6>
                    <div class="audit-timeline" id="wDetAuditLogs">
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

<!-- Modal Konfirmasi Selesai Welder -->
<div class="modal fade" id="welderFinishModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-check-circle me-2 text-success"></i> Selesaikan Pekerjaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="<?= BASEURL ?>/welder" method="POST" enctype="multipart/form-data" id="welderFinishForm">
                <?= Security::field() ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="status" value="Selesai">
                <input type="hidden" name="id" id="wFinishId">
                <div class="modal-body">
                    <p class="small text-muted mb-2">Pekerjaan:</p>
                    <p class="fw-semibold p-2 bg-light rounded border mb-3" id="wFinishDesc">-</p>
                    <div class="mb-3">
                        <label class="form-label" for="wFinishResultPhoto">Foto Hasil Pengerjaan (Opsional)</label>
                        <input type="file" class="form-control" name="result_photo" id="wFinishResultPhoto" accept="image/jpeg,image/png,image/gif,image/webp">
                        <small class="text-muted">Unggah dokumentasi hasil las. Foto Request awal tetap tersimpan terpisah.</small>
                        <div class="image-preview-box d-none" id="wFinishResultPreviewWrap">
                            <img src="" id="wFinishResultPreview" alt="Preview Hasil Pengerjaan" class="js-lightbox" data-title="Pratinjau Foto Hasil Pengerjaan">
                            <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="wFinishRemark">Catatan Penyelesaian (Opsional)</label>
                        <textarea class="form-control" name="remark" id="wFinishRemark" rows="3" placeholder="Misal: Pengelasan selesai dan dicek aman..."></textarea>
                    </div>
                    <div class="auto-time-banner mt-3">
                        <span><i class="far fa-clock me-1"></i> Waktu selesai tercatat otomatis:</span>
                        <strong data-live-clock="true"><?= Security::formatDateTime(Security::nowDateTime(), '-', true) ?></strong>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btnConfirmFinish">
                        <i class="fas fa-check me-1"></i> Konfirmasi Selesai
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Kelola Foto Hasil Pengerjaan Welder -->
<div class="modal fade" id="welderResultPhotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-camera me-2 text-success"></i> Foto Hasil Pengerjaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="<?= BASEURL ?>/welder" method="POST" enctype="multipart/form-data" id="welderResultPhotoForm">
                <?= Security::field() ?>
                <input type="hidden" name="action" value="upload_result_photo">
                <input type="hidden" name="id" id="wResPhotoId">
                <div class="modal-body">
                    <p class="small text-muted mb-2">Pekerjaan:</p>
                    <p class="fw-semibold p-2 bg-light rounded border mb-3" id="wResPhotoDesc">-</p>
                    <div class="mb-0">
                        <label class="form-label" for="wResPhotoInput">Upload / Ganti Foto Hasil Pengerjaan</label>
                        <input type="file" class="form-control" name="result_photo" id="wResPhotoInput" accept="image/jpeg,image/png,image/gif,image/webp">
                        <small class="text-muted">Format JPG, PNG, GIF, atau WEBP maks. 5 MB. Foto Request tetap tersimpan terpisah.</small>
                        <div class="image-preview-box d-none" id="wResPhotoPreviewWrap">
                            <img src="" id="wResPhotoPreview" alt="Preview Hasil Pengerjaan" class="js-lightbox" data-title="Foto Hasil Pengerjaan">
                            <span class="small text-muted">Klik gambar untuk memperbesar.</span>
                        </div>
                        <div class="form-check mt-2 d-none" id="wResRemoveWrap">
                            <input class="form-check-input" type="checkbox" id="wResRemoveCheck" name="remove_result_photo" value="1">
                            <label class="form-check-label small text-danger" for="wResRemoveCheck">Hapus foto hasil pengerjaan</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveWelderPhoto">
                        <i class="fas fa-save me-1"></i> Simpan Foto Hasil
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = '<?= BASEURL ?>';
    const tbody = document.getElementById('welderTasksTbody');
    const esc = (v) => AstoUI.escapeHtml(v);
    let activeDetailId = null;
    let liveSync = null;

    const tableManager = new AstoTableManager({
        tbody: '#welderTasksTbody',
        searchInput: '#searchWelderTasks',
        paginationList: '#welderTaskPaginationList',
        paginationInfo: '#welderTaskPaginationInfo',
        totalCountEl: '#welderTaskTotal',
        colspan: 6,
        rowsPerPage: 10
    });

    AstoUI.bindImagePreview('#wFinishResultPhoto', '#wFinishResultPreview', '#wFinishResultPreviewWrap');
    AstoUI.bindImagePreview('#wResPhotoInput', '#wResPhotoPreview', '#wResPhotoPreviewWrap');

    function buildWelderRowHtml(req, idx, isHighlighted) {
        const st = req.status || '';
        const photoUrl = req.photo_url || '';
        const resUrl = req.result_photo_url || '';
        const thumbs = window.AstoLiveSync.renderThumbsHtml(photoUrl, resUrl, req.description || '', req.lokasi || '');
        const searchText = [req.description, req.user_nama, req.lokasi, st, req.code_user].filter(Boolean).join(' ').toLowerCase();

        const photoBtn = (st === 'Dalam Proses' || st === 'Selesai') ? `
            <button type="button" class="btn btn-outline-secondary btn-icon-sq welder-photo-btn"
                data-id="${req.id}"
                data-desc="${esc(req.description || '')}"
                data-result-photo="${esc(resUrl)}"
                title="Upload / Kelola Foto Hasil Pengerjaan">
                <i class="fas fa-camera"></i>
            </button>` : '';

        let actionBtn = `<span class="badge bg-light text-secondary border">Tuntas</span>`;
        if (st === 'Ditugaskan') {
            actionBtn = `
                <button type="button" class="btn btn-primary btn-action-label welder-start-btn"
                    data-id="${req.id}"
                    data-desc="${esc(req.description || '')}">
                    <i class="fas fa-play"></i> Mulai
                </button>`;
        } else if (st === 'Dalam Proses') {
            actionBtn = `
                <button type="button" class="btn btn-success btn-action-label welder-finish-btn"
                    data-id="${req.id}"
                    data-desc="${esc(req.description || '')}">
                    <i class="fas fa-check"></i> Selesai
                </button>`;
        }

        return `
            <tr data-id="${req.id}" data-search-text="${esc(searchText)}" class="${isHighlighted ? 'row-just-updated' : ''}">
                <td class="col-no text-muted fw-semibold row-number">${idx + 1}</td>
                <td class="col-report">
                    <div class="report-cell">
                        ${thumbs}
                        <div class="report-cell-body">
                            <span class="report-title" title="${esc(req.description || '')}">${esc(req.description || '')}</span>
                            <div class="report-meta">
                                <span class="report-meta-code">${esc(req.code_user || ('REQ-' + String(req.id).padStart(4, '0')))}</span>
                                <span class="report-meta-qty">Qty: ${req.qty || 1}</span>
                                <span class="report-meta-loc" title="${esc(req.lokasi || '-')}"><i class="fas fa-map-marker-alt text-danger"></i>${esc(req.lokasi || '-')}</span>
                            </div>
                        </div>
                    </div>
                </td>
                <td class="col-reporter">
                    <span class="small fw-semibold text-truncate d-block" title="${esc(req.user_nama || '-')}">${esc(req.user_nama || '-')}</span>
                </td>
                <td class="col-time">${window.AstoLiveSync.renderTimeStackHtml(req)}</td>
                <td class="col-status">
                    <div class="status-cell">
                        <span class="badge ${esc(req.badge_class || 'badge-draft')}">${esc(st || '-')}</span>
                        <span class="status-time" title="Update status: ${esc(req.status_updated_at_full || req.updated_at_full || '-')}">
                            <i class="far fa-clock me-1"></i>${esc(req.status_updated_at_fmt || req.updated_at_fmt || '-')}
                        </span>
                    </div>
                </td>
                <td class="col-actions">
                    <div class="action-group">
                        <button type="button" class="btn btn-outline-dark btn-icon-sq welder-detail-btn" data-id="${req.id}" title="Lihat Detail &amp; Riwayat">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${photoBtn}
                        ${actionBtn}
                    </div>
                </td>
            </tr>`;
    }

    function fillWelderDetailModal(d) {
        activeDetailId = String(d.id);
        document.getElementById('wDetId').textContent = '#' + (d.code_user || ('REQ-' + String(d.id || 0).padStart(4, '0')));
        document.getElementById('wDetUser').textContent = d.user_nama || '-';
        document.getElementById('wDetDesc').textContent = d.description || '-';
        document.getElementById('wDetKeperluan').textContent = d.keperluan || '-';
        document.getElementById('wDetQty').textContent = d.qty || '1';
        document.getElementById('wDetMonth').textContent = d.month || '-';
        document.getElementById('wDetLokasi').textContent = d.lokasi || '-';
        document.getElementById('wDetRemark').textContent = d.remark || '-';

        const stEl = document.getElementById('wDetStatus');
        if (stEl) {
            stEl.textContent = d.status || '-';
            stEl.className = `badge ${d.badge_class || 'badge-draft'}`;
        }

        const imgRow = document.getElementById('wDetImagesRow');
        const pWrap = document.getElementById('wDetPhotoWrap');
        const pImg = document.getElementById('wDetPhoto');
        const rWrap = document.getElementById('wDetResultPhotoWrap');
        const rImg = document.getElementById('wDetResultPhoto');
        const reqUrl = d.photo_url || '';
        const resUrl = d.result_photo_url || '';

        if (reqUrl) {
            pImg.src = reqUrl;
            pImg.dataset.src = reqUrl;
            pImg.dataset.title = `${d.description || 'Tugas'} — Foto Request`;
            pWrap.classList.remove('d-none');
            pWrap.className = resUrl ? 'col-6' : 'col-12';
        } else {
            pImg.src = '';
            pWrap.classList.add('d-none');
        }

        if (resUrl) {
            rImg.src = resUrl;
            rImg.dataset.src = resUrl;
            rImg.dataset.title = `${d.description || 'Tugas'} — Foto Hasil Pengerjaan`;
            rWrap.classList.remove('d-none');
            rWrap.className = reqUrl ? 'col-6' : 'col-12';
        } else {
            rImg.src = '';
            rWrap.classList.add('d-none');
        }

        imgRow.classList.toggle('d-none', !(reqUrl || resUrl));
        const gridEl = document.getElementById('wDetTimelineGrid');
        if (gridEl) gridEl.innerHTML = window.AstoLiveSync.renderTimestampGridHtml(d);
    }

    if (window.AstoLiveSync) {
        liveSync = window.AstoLiveSync.create({
            baseUrl,
            intervalMs: 3000,
            indicatorSelector: '#welderLiveSyncPill',
            onUpdate: function (payload, meta) {
                const rows = payload.data || [];
                const stats = payload.stats || {};
                const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = String(val ?? 0); };
                setTxt('welderStatTotal', stats.total);
                setTxt('welderStatAssigned', stats.ditugaskan);
                setTxt('welderStatProcess', stats.dalam_proses);
                setTxt('welderStatDone', stats.selesai);

                if (rows.length === 0) {
                    tbody.innerHTML = `<tr class="no-data-row"><td colspan="6" class="text-center py-5 text-muted"><i class="far fa-folder-open mb-3 d-block" style="font-size: 2.5rem; opacity: 0.3;"></i><div class="fw-semibold">Belum Ada Tugas Pengelasan</div></td></tr>`;
                } else {
                    tbody.innerHTML = rows.map((r, i) => buildWelderRowHtml(r, i, meta.changedIds.has(String(r.id)))).join('');
                }
                tableManager.refreshRows();

                const modalEl = document.getElementById('welderDetailModal');
                if (activeDetailId && modalEl && modalEl.classList.contains('show') && meta.changedIds.has(String(activeDetailId))) {
                    const updated = rows.find((r) => String(r.id) === String(activeDetailId));
                    if (updated) {
                        fillWelderDetailModal(updated);
                        window.AstoLiveSync.loadRequestHistory({
                            baseUrl,
                            id: activeDetailId,
                            containerEl: document.getElementById('wDetAuditLogs'),
                        });
                    }
                }
            }
        });
    }

    document.getElementById('welderDetailModal')?.addEventListener('hidden.bs.modal', function () {
        activeDetailId = null;
    });

    tbody.addEventListener('click', async function (e) {
        const detBtn = e.target.closest('.welder-detail-btn');
        if (detBtn) {
            const id = detBtn.dataset.id;
            AstoUI.showLoading('Memuat Detail...', 'Mengambil data tugas & riwayat waktu.');
            try {
                const fd = new FormData();
                fd.append('action', 'get_detail');
                fd.append('id', id);
                const res = await fetch(`${baseUrl}/ajax/welder_requests`, { method: 'POST', body: fd });
                const json = await res.json();
                AstoUI.closeLoading();
                if (json.status === 'success' && json.data) {
                    fillWelderDetailModal(json.data);
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('welderDetailModal')).show();
                    window.AstoLiveSync.loadRequestHistory({
                        baseUrl,
                        id,
                        containerEl: document.getElementById('wDetAuditLogs'),
                    });
                } else {
                    AstoUI.toast('error', json.message || 'Gagal memuat detail tugas.');
                }
            } catch (_) {
                AstoUI.closeLoading();
                AstoUI.toast('error', 'Gagal terhubung ke server.');
            }
            return;
        }

        const photoBtn = e.target.closest('.welder-photo-btn');
        if (photoBtn) {
            document.getElementById('wResPhotoId').value = photoBtn.dataset.id || '';
            document.getElementById('wResPhotoDesc').textContent = photoBtn.dataset.desc || '-';
            const input = document.getElementById('wResPhotoInput');
            const prevWrap = document.getElementById('wResPhotoPreviewWrap');
            const prevImg = document.getElementById('wResPhotoPreview');
            const remWrap = document.getElementById('wResRemoveWrap');
            const remCheck = document.getElementById('wResRemoveCheck');

            if (input) input.value = '';
            if (remCheck) remCheck.checked = false;

            if (photoBtn.dataset.resultPhoto) {
                prevImg.src = photoBtn.dataset.resultPhoto;
                prevImg.dataset.src = photoBtn.dataset.resultPhoto;
                prevImg.dataset.existingSrc = photoBtn.dataset.resultPhoto;
                prevImg.dataset.hasExisting = '1';
                prevWrap.classList.remove('d-none');
                remWrap?.classList.remove('d-none');
            } else {
                prevImg.src = '';
                delete prevImg.dataset.existingSrc;
                delete prevImg.dataset.hasExisting;
                prevWrap.classList.add('d-none');
                remWrap?.classList.add('d-none');
            }
            if (input && remCheck && !input.dataset.removeSyncBound) {
                input.dataset.removeSyncBound = '1';
                input.addEventListener('change', function () {
                    if (this.files && this.files.length > 0) remCheck.checked = false;
                });
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('welderResultPhotoModal')).show();
            return;
        }

        const startBtn = e.target.closest('.welder-start-btn');
        if (startBtn) {
            const id = startBtn.dataset.id;
            const ok = await AstoUI.confirm({
                title: 'Mulai Pekerjaan?',
                html: `Tandai pekerjaan <b>${esc(startBtn.dataset.desc)}</b> sebagai <b>Dalam Proses</b>?<br><small class="text-muted">Waktu mulai otomatis tercatat hingga detik.</small>`,
                confirmText: 'Ya, Mulai'
            });
            if (!ok) return;

            AstoUI.setButtonLoading(startBtn, true, 'Memproses...');
            try {
                const fd = new FormData();
                fd.append('action', 'update_status');
                fd.append('id', id);
                fd.append('status', 'Dalam Proses');
                const res = await fetch(`${baseUrl}/ajax/welder_requests`, { method: 'POST', body: fd });
                const json = await res.json();
                if (json.status === 'success') {
                    AstoUI.toast('success', json.message || 'Status diperbarui ke Dalam Proses.');
                    if (liveSync) {
                        await liveSync.syncNow(true);
                        liveSync.broadcastChange({ action: 'update_status', id, status: 'Dalam Proses' });
                    }
                } else {
                    AstoUI.toast('error', json.message || 'Gagal memperbarui status.');
                    AstoUI.setButtonLoading(startBtn, false);
                }
            } catch (_) {
                AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
                AstoUI.setButtonLoading(startBtn, false);
            }
            return;
        }

        const finishBtn = e.target.closest('.welder-finish-btn');
        if (finishBtn) {
            document.getElementById('wFinishId').value = finishBtn.dataset.id || '';
            document.getElementById('wFinishDesc').textContent = finishBtn.dataset.desc || '-';
            document.getElementById('wFinishRemark').value = '';
            const fInput = document.getElementById('wFinishResultPhoto');
            if (fInput) fInput.value = '';
            document.getElementById('wFinishResultPreviewWrap')?.classList.add('d-none');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('welderFinishModal')).show();
        }
    });

    document.getElementById('welderFinishForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = document.getElementById('btnConfirmFinish');
        AstoUI.setButtonLoading(btn, true, 'Menyimpan...');
        try {
            const fd = new FormData(this);
            fd.set('action', 'update_status');
            fd.set('status', 'Selesai');
            const res = await fetch(`${baseUrl}/ajax/welder_requests`, { method: 'POST', body: fd });
            const json = await res.json();
            if (json.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('welderFinishModal'))?.hide();
                AstoUI.toast('success', json.message || 'Pekerjaan selesai.');
                if (liveSync) {
                    await liveSync.syncNow(true);
                    liveSync.broadcastChange({ action: 'update_status', status: 'Selesai' });
                }
            } else {
                AstoUI.toast('error', json.message || 'Gagal menyelesaikan pekerjaan.');
            }
        } catch (_) {
            AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
        } finally {
            AstoUI.setButtonLoading(btn, false);
        }
    });

    document.getElementById('welderResultPhotoForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const hasFile = document.getElementById('wResPhotoInput')?.files?.length > 0;
        const remove = document.getElementById('wResRemoveCheck')?.checked;
        if (!hasFile && !remove) {
            AstoUI.toast('warning', 'Pilih foto hasil pengerjaan atau centang hapus foto.');
            return;
        }
        const btn = document.getElementById('btnSaveWelderPhoto');
        AstoUI.setButtonLoading(btn, true, 'Menyimpan...');
        try {
            const fd = new FormData(this);
            fd.set('action', 'upload_result_photo');
            const res = await fetch(`${baseUrl}/ajax/welder_requests`, { method: 'POST', body: fd });
            const json = await res.json();
            if (json.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('welderResultPhotoModal'))?.hide();
                AstoUI.toast('success', json.message || 'Foto hasil diperbarui.');
                if (liveSync) {
                    await liveSync.syncNow(true);
                    liveSync.broadcastChange({ action: 'upload_result_photo' });
                }
            } else {
                AstoUI.toast('error', json.message || 'Gagal memperbarui foto hasil.');
            }
        } catch (_) {
            AstoUI.toast('error', 'Terjadi kesalahan koneksi.');
        } finally {
            AstoUI.setButtonLoading(btn, false);
        }
    });
});
</script>
