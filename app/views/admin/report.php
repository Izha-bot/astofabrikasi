<?php
$requests = $requests ?? [];
$welders = $welders ?? [];
$activeWelders = array_filter($welders, fn($w) => !empty($w['is_active']));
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
            <span class="stat-value"><?= count($requests) ?></span>
            <span class="stat-label">Total Permohonan</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= count(array_filter($requests, fn($r) => in_array($r['status'], ['Draft', 'Diajukan', 'Diverifikasi'], true))) ?></span>
            <span class="stat-label">Menunggu Proses</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-cogs"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= count(array_filter($requests, fn($r) => in_array($r['status'], ['Ditugaskan', 'Dalam Proses'], true))) ?></span>
            <span class="stat-label">Dalam Proses</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-check-double"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= count(array_filter($requests, fn($r) => in_array($r['status'], ['Selesai', 'Ditutup', 'Approved'], true))) ?></span>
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
    <div class="card-header flex-column flex-md-row align-items-start align-items-md-center gap-3">
        <div>
            <h5 class="card-title mb-1"><i class="fas fa-chart-line"></i> Rekap Seluruh Permohonan</h5>
            <span class="text-muted small">Total <b id="totalReportCount"><?= count($requests) ?></b> laporan &bull; Klik foto untuk memperbesar</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap w-100 w-md-auto justify-content-md-end">
            <div class="filter-tabs" id="reportFilterTabs">
                <button type="button" class="filter-tab-btn active" data-filter="all">Semua</button>
                <button type="button" class="filter-tab-btn" data-filter="menunggu">Menunggu</button>
                <button type="button" class="filter-tab-btn" data-filter="proses">Proses</button>
                <button type="button" class="filter-tab-btn" data-filter="selesai">Selesai</button>
            </div>
            <div class="position-relative" style="min-width: 195px;">
                <input type="text" class="form-control form-control-sm ps-4" id="searchReport" placeholder="Cari data..." style="border-radius: 8px;">
                <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" style="font-size: 0.78rem;"></i>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table" id="reportTable" data-custom-pagination="true">
            <thead>
                <tr>
                    <th style="width: 44px;" class="ps-4 text-center">
                        <input type="checkbox" class="select-all-check" id="selectAllReport" title="Pilih Semua">
                    </th>
                    <th style="width: 55px;">No</th>
                    <th>Deskripsi &amp; Kode</th>
                    <th>Bulan</th>
                    <th>Welder</th>
                    <th>Status</th>
                    <th class="text-center pe-4" style="min-width: 210px;">Kelola</th>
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
                ?>
                    <tr data-id="<?= (int) $request['id'] ?>"
                        data-status-category="<?= $statusCategory ?>"
                        data-search-text="<?= Security::e(strtolower(($request['description'] ?? '') . ' ' . ($request['lokasi'] ?? '') . ' ' . ($request['month'] ?? '') . ' ' . ($request['welder_nama'] ?? '') . ' ' . $st)) ?>">
                        <td class="ps-4 text-center">
                            <input type="checkbox" class="row-select-check-report" value="<?= (int) $request['id'] ?>">
                        </td>
                        <td class="text-muted fw-bold row-number"><?= $number++ ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <?php if ($photoUrl !== ''): ?>
                                    <img src="<?= Security::e($photoUrl) ?>"
                                        alt="Foto laporan" class="table-img-thumb js-lightbox"
                                        data-src="<?= Security::e($photoUrl) ?>"
                                        data-title="<?= Security::e($request['description'] ?? 'Foto Laporan') ?>"
                                        data-subtitle="<?= Security::e($request['lokasi'] ?? '') ?>">
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center bg-light rounded text-muted flex-shrink-0"
                                        style="width: 46px; height: 46px; border: 1.5px solid var(--ind-border);">
                                        <i class="fas fa-image" style="opacity: 0.55;"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="d-flex flex-column" style="max-width: 240px;">
                                    <span class="fw-bold text-truncate" title="<?= Security::e($request['description'] ?? '-') ?>">
                                        <?= Security::e($request['description'] ?? '-') ?>
                                    </span>
                                    <span class="text-muted small">
                                        REP-<?= str_pad((string) $request['id'], 5, '0', STR_PAD_LEFT) ?> &bull; <?= Security::e($request['lokasi'] ?? '-') ?>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="text-muted small">
                                <i class="far fa-calendar-alt me-1"></i><?= Security::e($request['month'] ?? '-') ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($request['welder_nama'])): ?>
                                <span class="badge bg-light border text-dark">
                                    <i class="fas fa-hard-hat text-warning me-1"></i><?= Security::e($request['welder_nama']) ?>
                                </span>
                            <?php else: ?>
                                <span class="badge bg-light border text-danger">Belum</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= Security::badgeClass($st) ?>"><?= Security::e($st ?: '-') ?></span>
                        </td>
                        <td class="text-center pe-4">
                            <div class="d-inline-flex gap-1 flex-wrap justify-content-center">
                                <button type="button" class="btn btn-sm btn-outline-dark admin-detail-btn"
                                    data-id="<?= (int) $request['id'] ?>" title="Lihat Detail">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success update-status-btn"
                                    data-id="<?= (int) $request['id'] ?>"
                                    data-desc="<?= Security::e($request['description'] ?? '') ?>"
                                    data-status="<?= Security::e($request['status'] ?? '') ?>"
                                    data-remark="<?= Security::e($request['remark'] ?? '') ?>"
                                    title="Update Status">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary assign-welder-btn"
                                    data-id="<?= (int) $request['id'] ?>"
                                    data-desc="<?= Security::e($request['description'] ?? '') ?>"
                                    data-welder-id="<?= (int) ($request['welder_id'] ?? 0) ?>"
                                    title="Tugaskan Welder">
                                    <i class="fas fa-hard-hat"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-info edit-report-btn"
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
                                    title="Edit Laporan">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary photo-report-btn"
                                    data-id="<?= (int) $request['id'] ?>" title="Update Foto">
                                    <i class="fas fa-camera"></i>
                                </button>
                                <a class="btn btn-sm btn-outline-danger"
                                    href="<?= BASEURL ?>/generate_pdf.php?id=<?= (int) $request['id'] ?>"
                                    target="_blank" rel="noopener" title="Download PDF">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger delete-report-btn"
                                    data-id="<?= (int) $request['id'] ?>"
                                    data-desc="<?= Security::e($request['description'] ?? '') ?>"
                                    title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr class="no-data-row">
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fas fa-folder-open d-block mb-3" style="font-size: 2.5rem; opacity: 0.3;"></i>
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
        colspan: 7
    });
});
</script>
