<?php
$requests = $requests ?? [];
$welders = $welders ?? [];
$activeWelders = array_filter($welders, fn($w) => !empty($w['is_active']));
require_once dirname(__DIR__) . '/templates/request_thumbs.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="mb-1 fw-bold">
            <i class="fas fa-file-contract me-2 text-success"></i> Laporan &amp; Rekap Fabrikasi
        </h4>
        <p class="text-muted mb-0 small">
            Kelola seluruh laporan, tindak lanjut welder, foto kerusakan, serta ekspor format Excel dan PDF.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addReportModal">
            <i class="fas fa-plus-circle"></i> Tambah Laporan
        </button>
        <a class="btn btn-outline-success" href="<?= BASEURL ?>/generate_excel.php">
            <i class="fas fa-file-excel"></i> Ekspor Excel
        </a>
        <a class="btn btn-outline-danger" href="<?= BASEURL ?>/generate_pdf_all.php" target="_blank" rel="noopener">
            <i class="fas fa-file-pdf"></i> Ekspor PDF
        </a>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-clipboard-list"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="repStatTotal"><?= count($requests) ?></span>
            <span class="stat-label">Total Permohonan</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="repStatMenunggu"><?= count(array_filter($requests, fn($r) => in_array($r['status'], ['Draft', 'Diajukan', 'Diverifikasi'], true))) ?></span>
            <span class="stat-label">Menunggu Proses</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-cogs"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="repStatProses"><?= count(array_filter($requests, fn($r) => in_array($r['status'], ['Ditugaskan', 'Dalam Proses'], true))) ?></span>
            <span class="stat-label">Dalam Proses</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-check-double"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="repStatSelesai"><?= count(array_filter($requests, fn($r) => in_array($r['status'], ['Selesai', 'Ditutup', 'Approved'], true))) ?></span>
            <span class="stat-label">Selesai</span>
        </div>
    </div>
</div>

<!-- Bulk Actions Bar -->
<div class="bulk-actions-bar" id="bulkActionsBarReport">
    <div class="bulk-actions-info">
        <i class="fas fa-check-circle fs-5"></i>
        <span>Data Terpilih:</span>
        <span class="bulk-actions-badge" id="selectedCountBadgeReport">0 Dipilih</span>
    </div>
    <div class="bulk-actions-buttons">
        <button type="button" class="btn-bulk-delete" id="btnBulkDeleteReport">
            <i class="fas fa-trash-alt"></i> Hapus Terpilih
        </button>
        <button type="button" class="btn-bulk-cancel" id="btnBulkCancelReport">
            <i class="fas fa-times"></i> Batal
        </button>
    </div>
</div>

<!-- Tabel Rekap Permohonan -->
<div class="card-green">
    <div class="card-header flex-column flex-lg-row align-items-start align-items-lg-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h5 class="card-title mb-0"><i class="fas fa-chart-line"></i> Rekap Seluruh Permohonan</h5>
            <span class="badge bg-light text-secondary border fw-semibold" style="font-size: 0.72rem; padding: 4px 10px;">
                <b id="totalReportCount" class="text-success"><?= count($requests) ?></b> Laporan
            </span>
        </div>
        <div class="table-toolbar w-100 w-lg-auto justify-content-lg-end">
            <div class="filter-tabs" id="reportFilterTabs">
                <button type="button" class="filter-tab-btn active" data-filter="all">Semua</button>
                <button type="button" class="filter-tab-btn" data-filter="menunggu">Menunggu</button>
                <button type="button" class="filter-tab-btn" data-filter="proses">Proses</button>
                <button type="button" class="filter-tab-btn" data-filter="selesai">Selesai</button>
            </div>
            <div class="table-search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" class="form-control" id="searchReport" placeholder="Cari laporan, area...">
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-compact" id="reportTable" data-custom-pagination="true">
            <thead>
                <tr>
                    <th class="col-check">
                        <input type="checkbox" class="select-all-check" id="selectAllReport" title="Pilih Semua">
                    </th>
                    <th class="col-no">No</th>
                    <th class="col-report">Laporan &amp; Area</th>
                    <th class="col-time" title="D = Dibuat, U = Diperbarui (WIB)">Waktu (D / U)</th>
                    <th class="col-welder">Welder</th>
                    <th class="col-status">Status</th>
                    <th class="col-actions">Aksi</th>
                </tr>
            </thead>
            <tbody id="reportTbody">
                <?php if ($requests): $number = 1; foreach ($requests as $request):
                    $st = $request['status'] ?? 'Draft';
                    $statusCategory = 'menunggu';
                    if (in_array($st, ['Ditugaskan', 'Dalam Proses', 'Progress'], true)) {
                        $statusCategory = 'proses';
                    } elseif (in_array($st, ['Selesai', 'Ditutup', 'Approved'], true)) {
                        $statusCategory = 'selesai';
                    }
                    $photoUrl = Security::imageUrlOrFallback($request['photo'] ?? '', '');
                    $resultPhotoUrl = Security::imageUrlOrFallback($request['result_photo'] ?? '', '');
                    $createdFmt = Security::formatDateTime($request['created_at'] ?? null);
                    $updatedFmt = Security::formatDateTime($request['updated_at'] ?? ($request['created_at'] ?? null));
                    $statusUpdFmt = Security::formatDateTime($request['status_updated_at'] ?? ($request['updated_at'] ?? ($request['created_at'] ?? null)));
                ?>
                    <tr data-id="<?= (int) $request['id'] ?>"
                        data-status-category="<?= $statusCategory ?>"
                        data-search-text="<?= Security::e(strtolower(($request['description'] ?? '') . ' ' . ($request['lokasi'] ?? '') . ' ' . ($request['month'] ?? '') . ' ' . ($request['welder_nama'] ?? '') . ' ' . $st . ' REP-' . str_pad((string) $request['id'], 5, '0', STR_PAD_LEFT))) ?>">
                        <td class="col-check">
                            <input type="checkbox" class="row-select-check-report" value="<?= (int) $request['id'] ?>">
                        </td>
                        <td class="col-no text-muted fw-semibold row-number"><?= $number++ ?></td>
                        <td class="col-report">
                            <div class="report-cell">
                                <?= render_request_thumbs($photoUrl, $resultPhotoUrl, (string) ($request['description'] ?? ''), (string) ($request['lokasi'] ?? '')) ?>
                                <div class="report-cell-body">
                                    <span class="report-title" title="<?= Security::e($request['description'] ?? '-') ?>">
                                        <?= Security::e($request['description'] ?? '-') ?>
                                    </span>
                                    <div class="report-meta">
                                        <span class="report-meta-code">REP-<?= str_pad((string) $request['id'], 5, '0', STR_PAD_LEFT) ?></span>
                                        <span class="report-meta-qty">Qty: <?= (int) ($request['qty'] ?? 1) ?></span>
                                        <span class="report-meta-loc" title="<?= Security::e($request['lokasi'] ?? '-') ?>">
                                            <i class="fas fa-map-marker-alt text-danger"></i><?= Security::e($request['lokasi'] ?? '-') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="col-time">
                            <div class="timestamp-stack" title="Dibuat: <?= Security::e($createdFmt) ?> WIB | Diperbarui: <?= Security::e($updatedFmt) ?> WIB | Periode: <?= Security::e($request['month'] ?? '-') ?>">
                                <span class="ts-row ts-primary"><span class="ts-badge is-create" title="Dibuat">D</span><?= $createdFmt ?></span>
                                <span class="ts-row ts-secondary"><span class="ts-badge is-update" title="Diperbarui">U</span><?= $updatedFmt ?></span>
                            </div>
                        </td>
                        <td class="col-welder">
                            <?php if (!empty($request['welder_nama'])): ?>
                                <span class="welder-pill" title="<?= Security::e($request['welder_nama']) ?>">
                                    <i class="fas fa-hard-hat text-warning"></i><span class="text-truncate"><?= Security::e($request['welder_nama']) ?></span>
                                </span>
                            <?php else: ?>
                                <span class="welder-pill is-empty">Belum Ada</span>
                            <?php endif; ?>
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
                                <button type="button" class="btn btn-outline-dark btn-icon-sq admin-detail-btn"
                                    data-id="<?= (int) $request['id'] ?>" title="Lihat Detail &amp; Riwayat">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-outline-success btn-icon-sq update-status-btn"
                                    data-id="<?= (int) $request['id'] ?>"
                                    data-desc="<?= Security::e($request['description'] ?? '') ?>"
                                    data-status="<?= Security::e($request['status'] ?? '') ?>"
                                    data-remark="<?= Security::e($request['remark'] ?? '') ?>"
                                    title="Update Status">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-icon-sq assign-welder-btn"
                                    data-id="<?= (int) $request['id'] ?>"
                                    data-desc="<?= Security::e($request['description'] ?? '') ?>"
                                    data-welder-id="<?= (int) ($request['welder_id'] ?? 0) ?>"
                                    title="Tugaskan Welder">
                                    <i class="fas fa-hard-hat"></i>
                                </button>
                                <button type="button" class="btn btn-outline-info btn-icon-sq edit-report-btn"
                                    data-id="<?= (int) $request['id'] ?>"
                                    data-desc="<?= Security::e($request['description'] ?? '') ?>"
                                    data-month="<?= Security::e($request['month'] ?? '') ?>"
                                    data-qty="<?= (int) ($request['qty'] ?? 1) ?>"
                                    data-keperluan="<?= Security::e($request['keperluan'] ?? '') ?>"
                                    data-lokasi="<?= Security::e($request['lokasi'] ?? '') ?>"
                                    data-status="<?= Security::e($request['status'] ?? '') ?>"
                                    data-welder-id="<?= (int) ($request['welder_id'] ?? 0) ?>"
                                    data-remark="<?= Security::e($request['remark'] ?? '') ?>"
                                    data-photo="<?= Security::e($photoUrl) ?>"
                                    data-result-photo="<?= Security::e($resultPhotoUrl) ?>"
                                    data-created-at-full="<?= Security::e(Security::formatDateTime($request['created_at'] ?? null, '-', true)) ?>"
                                    data-updated-at-full="<?= Security::e(Security::formatDateTime($request['updated_at'] ?? ($request['created_at'] ?? null), '-', true)) ?>"
                                    title="Edit Laporan">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-icon-sq photo-report-btn"
                                    data-id="<?= (int) $request['id'] ?>"
                                    data-desc="<?= Security::e($request['description'] ?? '') ?>"
                                    data-photo="<?= Security::e($photoUrl) ?>"
                                    data-result-photo="<?= Security::e($resultPhotoUrl) ?>"
                                    title="Kelola Foto Request &amp; Hasil">
                                    <i class="fas fa-camera"></i>
                                </button>
                                <a class="btn btn-outline-danger btn-icon-sq"
                                    href="<?= BASEURL ?>/generate_pdf.php?id=<?= (int) $request['id'] ?>"
                                    target="_blank" rel="noopener" title="Download PDF">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                                <button type="button" class="btn btn-outline-danger btn-icon-sq delete-report-btn"
                                    data-id="<?= (int) $request['id'] ?>"
                                    data-desc="<?= Security::e($request['description'] ?? '') ?>"
                                    title="Hapus Laporan">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr class="no-data-row">
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fas fa-folder-open d-block mb-3" style="font-size: 2.2rem; opacity: 0.3;"></i>
                            <div class="fw-semibold">Belum Ada Rekap Laporan</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="table-pagination-nav" id="reportPaginationNav">
        <div class="table-pagination-info" id="reportPaginationInfo">Menampilkan <b>0</b> entri</div>
        <ul class="custom-pagination" id="reportPaginationList"></ul>
    </div>
</div>

<?php require dirname(__DIR__) . '/templates/report_modals.php'; ?>

<script src="<?= ASSETS ?>/js/admin-requests.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    initAdminRequestsPage({
        baseUrl: '<?= BASEURL ?>',
        mode: 'report',
        tbodySelector: '#reportTbody',
        searchSelector: '#searchReport',
        filterTabsSelector: '#reportFilterTabs .filter-tab-btn',
        paginationListSelector: '#reportPaginationList',
        paginationInfoSelector: '#reportPaginationInfo',
        totalCountSelector: '#totalReportCount',
        selectAllSelector: '#selectAllReport',
        rowCheckboxSelector: '.row-select-check-report',
        bulkBarSelector: '#bulkActionsBarReport',
        selectedBadgeSelector: '#selectedCountBadgeReport',
        bulkDeleteSelector: '#btnBulkDeleteReport',
        bulkCancelSelector: '#btnBulkCancelReport',
        colspan: 7,
        onStatsUpdate: function (stats) {
            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = String(val ?? 0); };
            setTxt('repStatTotal', stats.total);
            setTxt('repStatMenunggu', stats.menunggu);
            setTxt('repStatProses', stats.proses);
            setTxt('repStatSelesai', stats.selesai);
        }
    });
});
</script>
