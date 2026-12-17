<?php
$requests = $requests ?? [];
$welder = $welder ?? null;
$totalTasks = count($requests);
$assignedCount = count(array_filter($requests, fn($r) => ($r['status'] ?? '') === 'Ditugaskan'));
$processCount = count(array_filter($requests, fn($r) => ($r['status'] ?? '') === 'Dalam Proses'));
$doneCount = count(array_filter($requests, fn($r) => in_array($r['status'] ?? '', ['Selesai', 'Ditutup'], true)));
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
            <span class="stat-value"><?= $totalTasks ?></span>
            <span class="stat-label">Total Tugas</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-clipboard-check"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= $assignedCount ?></span>
            <span class="stat-label">Siap Dikerjakan</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-cogs"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= $processCount ?></span>
            <span class="stat-label">Dalam Proses</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-check-double"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= $doneCount ?></span>
            <span class="stat-label">Selesai</span>
        </div>
    </div>
</div>

<div class="card-green">
    <div class="card-header flex-column flex-md-row align-items-start align-items-md-center gap-3">
        <div>
            <h5 class="card-title mb-1"><i class="fas fa-hard-hat"></i> Daftar Tugas Pengelasan</h5>
            <span class="text-muted small">Total <b id="welderTaskTotal"><?= $totalTasks ?></b> tugas &bull; Klik foto untuk memperbesar</span>
        </div>
        <div class="position-relative" style="min-width: 215px;">
            <input type="text" class="form-control form-control-sm ps-4" id="searchWelderTasks" placeholder="Cari tugas..." style="border-radius: 8px;">
            <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" style="font-size: 0.78rem;"></i>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table" id="welderTasksTable" data-custom-pagination="true">
            <thead>
                <tr>
                    <th class="ps-4" style="width: 55px;">No</th>
                    <th>Foto &amp; Deskripsi Pekerjaan</th>
                    <th>Pelapor</th>
                    <th>Lokasi</th>
                    <th>Status</th>
                    <th class="text-center pe-4" style="min-width: 190px;">Aksi</th>
                </tr>
            </thead>
            <tbody id="welderTasksTbody">
                <?php if (!empty($requests)): $no = 1; foreach ($requests as $req):
                    $st = $req['status'] ?? '';
                    $photoUrl = Security::imageUrlOrFallback($req['photo'] ?? '', '');
                ?>
                    <tr data-search-text="<?= Security::e(strtolower(($req['description'] ?? '') . ' ' . ($req['user_nama'] ?? '') . ' ' . ($req['lokasi'] ?? '') . ' ' . $st)) ?>">
                        <td class="ps-4 text-muted fw-bold row-number"><?= $no++ ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <?php if ($photoUrl !== ''): ?>
                                    <img src="<?= Security::e($photoUrl) ?>" alt="Foto Tugas"
                                        class="table-img-thumb js-lightbox"
                                        data-src="<?= Security::e($photoUrl) ?>"
                                        data-title="<?= Security::e($req['description'] ?? 'Foto Tugas') ?>"
                                        data-subtitle="<?= Security::e($req['lokasi'] ?? '') ?>">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center bg-light rounded text-muted flex-shrink-0"
                                        style="width: 46px; height: 46px; border: 1.5px solid var(--ind-border);">
                                        <i class="fas fa-image" style="opacity: 0.55;"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="d-flex flex-column" style="max-width: 250px;">
                                    <span class="fw-bold text-truncate" title="<?= Security::e($req['description'] ?? '') ?>">
                                        <?= Security::e($req['description'] ?? '') ?>
                                    </span>
                                    <small class="text-muted">
                                        <i class="far fa-calendar-alt me-1"></i><?= Security::e($req['month'] ?? '-') ?> &bull; Qty: <?= (int) ($req['qty'] ?? 1) ?>
                                    </small>
                                </div>
                            </div>
                        </td>
                        <td class="small fw-semibold"><?= Security::e($req['user_nama'] ?? '-') ?></td>
                        <td class="small text-muted">
                            <i class="fas fa-map-marker-alt text-danger me-1"></i><?= Security::e($req['lokasi'] ?? '-') ?>
                        </td>
                        <td>
                            <span class="badge <?= Security::badgeClass($st) ?>"><?= Security::e($st ?: '-') ?></span>
                        </td>
                        <td class="text-center pe-4">
                            <div class="d-inline-flex gap-1 flex-wrap justify-content-center">
                                <button type="button" class="btn btn-sm btn-outline-dark welder-detail-btn"
                                    data-id="<?= (int) $req['id'] ?>"
                                    data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                    data-keperluan="<?= Security::e($req['keperluan'] ?? '') ?>"
                                    data-qty="<?= (int) ($req['qty'] ?? 1) ?>"
                                    data-month="<?= Security::e($req['month'] ?? '') ?>"
                                    data-location="<?= Security::e($req['lokasi'] ?? '') ?>"
                                    data-user="<?= Security::e($req['user_nama'] ?? '-') ?>"
                                    data-status="<?= Security::e($st) ?>"
                                    data-remark="<?= Security::e($req['remark'] ?? '-') ?>"
                                    data-photo="<?= Security::e($photoUrl) ?>"
                                    title="Lihat Detail">
                                    <i class="fas fa-eye"></i>
                                </button>

                                <?php if ($st === 'Ditugaskan'): ?>
                                    <form action="<?= BASEURL ?>/welder" method="POST" class="d-inline welder-status-form">
                                        <?= Security::field() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="id" value="<?= (int) $req['id'] ?>">
                                        <input type="hidden" name="status" value="Dalam Proses">
                                        <button type="button" class="btn btn-sm btn-primary welder-start-btn"
                                            data-desc="<?= Security::e($req['description'] ?? '') ?>">
                                            <i class="fas fa-play"></i> Mulai Proses
                                        </button>
                                    </form>
                                <?php elseif ($st === 'Dalam Proses'): ?>
                                    <button type="button" class="btn btn-sm btn-success welder-finish-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>">
                                        <i class="fas fa-check"></i> Tandai Selesai
                                    </button>
                                <?php else: ?>
                                    <span class="badge bg-light text-secondary border">Selesai</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr class="no-data-row">
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="far fa-folder-open mb-3 d-block" style="font-size: 2.5rem; opacity: 0.3;"></i>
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
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fas fa-hard-hat me-2 text-success"></i> Detail Tugas <span id="wDetId" class="text-muted fs-6"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 d-none" id="wDetPhotoWrap">
                    <img src="" id="wDetPhoto" alt="Foto Pekerjaan" class="w-100 rounded-3 border js-lightbox"
                        style="max-height: 220px; object-fit: cover;" title="Klik untuk memperbesar">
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
            <form action="<?= BASEURL ?>/welder" method="POST" id="welderFinishForm">
                <?= Security::field() ?>
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="status" value="Selesai">
                <input type="hidden" name="id" id="wFinishId">
                <div class="modal-body">
                    <p class="small text-muted mb-2">Pekerjaan:</p>
                    <p class="fw-semibold p-2 bg-light rounded border mb-3" id="wFinishDesc">-</p>
                    <div class="mb-0">
                        <label class="form-label" for="wFinishRemark">Catatan Penyelesaian (Opsional)</label>
                        <textarea class="form-control" name="remark" id="wFinishRemark" rows="3" placeholder="Misal: Pengelasan selesai dan dicek aman..."></textarea>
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('welderTasksTbody');

    new AstoTableManager({
        tbody: '#welderTasksTbody',
        searchInput: '#searchWelderTasks',
        paginationList: '#welderTaskPaginationList',
        paginationInfo: '#welderTaskPaginationInfo',
        totalCountEl: '#welderTaskTotal',
        colspan: 6,
        rowsPerPage: 10
    });

    tbody.addEventListener('click', async function (e) {
        const detBtn = e.target.closest('.welder-detail-btn');
        if (detBtn) {
            document.getElementById('wDetId').textContent = '#REQ-' + String(detBtn.dataset.id || 0).padStart(4, '0');
            document.getElementById('wDetUser').textContent = detBtn.dataset.user || '-';
            document.getElementById('wDetDesc').textContent = detBtn.dataset.desc || '-';
            document.getElementById('wDetKeperluan').textContent = detBtn.dataset.keperluan || '-';
            document.getElementById('wDetQty').textContent = detBtn.dataset.qty || '1';
            document.getElementById('wDetMonth').textContent = detBtn.dataset.month || '-';
            document.getElementById('wDetLokasi').textContent = detBtn.dataset.location || '-';
            document.getElementById('wDetRemark').textContent = detBtn.dataset.remark || '-';
            document.getElementById('wDetStatus').textContent = detBtn.dataset.status || '-';

            const pWrap = document.getElementById('wDetPhotoWrap');
            const pImg = document.getElementById('wDetPhoto');
            if (detBtn.dataset.photo) {
                pImg.src = detBtn.dataset.photo;
                pImg.dataset.src = detBtn.dataset.photo;
                pImg.dataset.title = detBtn.dataset.desc || 'Foto Tugas';
                pWrap.classList.remove('d-none');
            } else {
                pWrap.classList.add('d-none');
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('welderDetailModal')).show();
            return;
        }

        const startBtn = e.target.closest('.welder-start-btn');
        if (startBtn) {
            const form = startBtn.closest('.welder-status-form');
            const ok = await AstoUI.confirm({
                title: 'Mulai Pekerjaan?',
                html: `Tandai pekerjaan <b>${AstoUI.escapeHtml(startBtn.dataset.desc)}</b> sebagai <b>Dalam Proses</b>?`,
                confirmText: 'Ya, Mulai'
            });
            if (ok && form) {
                AstoUI.showLoading('Memperbarui Status...');
                form.submit();
            }
            return;
        }

        const finishBtn = e.target.closest('.welder-finish-btn');
        if (finishBtn) {
            document.getElementById('wFinishId').value = finishBtn.dataset.id || '';
            document.getElementById('wFinishDesc').textContent = finishBtn.dataset.desc || '-';
            document.getElementById('wFinishRemark').value = '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('welderFinishModal')).show();
        }
    });

    document.getElementById('welderFinishForm')?.addEventListener('submit', function () {
        AstoUI.setButtonLoading(document.getElementById('btnConfirmFinish'), true, 'Menyimpan...');
    });
});
</script>
