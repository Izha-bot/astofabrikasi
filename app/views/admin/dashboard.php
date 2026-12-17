<?php
$requests = $requests ?? [];
$welders = $welders ?? [];
$activeWelders = array_filter($welders, fn($w) => !empty($w['is_active']));
$statusRaw = $status_counts ?? [];
$totalPermohonan = (int) ($total_requests ?? count($requests));
$totalPending = (int) (($statusRaw['Draft'] ?? 0) + ($statusRaw['Diajukan'] ?? 0) + ($statusRaw['Diverifikasi'] ?? 0) + ($statusRaw['Open'] ?? 0) + ($statusRaw['Pending'] ?? 0));
$totalSelesai = (int) (($statusRaw['Selesai'] ?? 0) + ($statusRaw['Ditutup'] ?? 0) + ($statusRaw['Approved'] ?? 0));
$totalProgress = (int) (($statusRaw['Ditugaskan'] ?? 0) + ($statusRaw['Dalam Proses'] ?? 0) + ($statusRaw['Progress'] ?? 0));

$statusCounts = [
    'Menunggu' => $totalPending,
    'Proses'   => $totalProgress,
    'Selesai'  => $totalSelesai,
];
$monthCounts = $month_counts ?? [];
?>

<!-- Welcome & Quick Actions -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
    <div>
        <h4 class="mb-1 fw-bold">Selamat Datang, <?= Security::e($_SESSION['nama'] ?? 'Admin') ?></h4>
        <p class="text-muted mb-0 small">
            Ringkasan pemantauan dan pengelolaan data fabrikasi hari ini &mdash; <?= date('d M Y') ?>
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addReportModal">
            <i class="fas fa-plus-circle"></i> Tambah Laporan
        </button>
        <a href="<?= BASEURL ?>/admin/manage_welders" class="btn btn-outline-primary">
            <i class="fas fa-hard-hat"></i> Kelola Welder
        </a>
        <a href="<?= BASEURL ?>/admin/report" class="btn btn-outline-secondary">
            <i class="fas fa-file-invoice"></i> Rekap Laporan
        </a>
    </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-icon green"><i class="fas fa-clipboard-list"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= $totalPermohonan ?></span>
            <span class="stat-label">Total Permohonan</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= $totalPending ?></span>
            <span class="stat-label">Menunggu Proses</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-cogs"></i></div>
        <div class="stat-info">
            <span class="stat-value"><?= $totalProgress ?></span>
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

<!-- Analytics Charts -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card-green h-100 mb-0">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-chart-bar"></i> Statistik Permohonan per Bulan</h5>
            </div>
            <div class="p-4" style="height: 300px;">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-green h-100 mb-0">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-chart-pie"></i> Proporsi Status</h5>
            </div>
            <div class="p-4 d-flex justify-content-center align-items-center" style="height: 300px;">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Actions Floating Bar -->
<div class="bulk-actions-bar" id="bulkActionsBarDashboard">
    <div class="bulk-actions-info">
        <i class="fas fa-check-circle fs-5"></i>
        <span>Data Terpilih:</span>
        <span class="bulk-actions-badge" id="selectedCountBadgeDashboard">0 Dipilih</span>
    </div>
    <div class="bulk-actions-buttons">
        <button type="button" class="btn-bulk-delete" id="btnBulkDeleteDashboard">
            <i class="fas fa-trash-alt"></i> Hapus Terpilih
        </button>
        <button type="button" class="btn-bulk-cancel" id="btnBulkCancelDashboard">
            <i class="fas fa-times"></i> Batal
        </button>
    </div>
</div>

<!-- Tabel Data Laporan -->
<div class="card-green" id="dashboardReportCard">
    <div class="card-header flex-column flex-md-row align-items-start align-items-md-center gap-3">
        <div>
            <h5 class="card-title mb-1">
                <i class="fas fa-tools"></i> Data Laporan Fabrikasi
            </h5>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-light text-success border px-2 py-1" style="font-size: 0.74rem;">
                    Total: <span id="totalDataCount"><?= count($requests) ?></span> Laporan
                </span>
                <span class="text-muted small">&bull; Klik foto untuk memperbesar</span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap w-100 w-md-auto justify-content-md-end">
            <div class="filter-tabs" id="statusFilterTabs">
                <button type="button" class="filter-tab-btn active" data-filter="all">Semua</button>
                <button type="button" class="filter-tab-btn" data-filter="menunggu">Menunggu</button>
                <button type="button" class="filter-tab-btn" data-filter="proses">Proses</button>
                <button type="button" class="filter-tab-btn" data-filter="selesai">Selesai</button>
            </div>

            <div class="position-relative" style="min-width: 195px;">
                <input type="text" class="form-control form-control-sm ps-4" id="searchDashboardReport"
                    placeholder="Cari deskripsi, lokasi..." style="border-radius: 8px;">
                <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-2 text-muted" style="font-size: 0.78rem;"></i>
            </div>

            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="fas fa-download me-1"></i> Ekspor
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <a class="dropdown-item" href="<?= BASEURL ?>/generate_excel.php">
                            <i class="fas fa-file-excel text-success me-2"></i> Ekspor Excel (.xlsx)
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= BASEURL ?>/generate_pdf_all.php" target="_blank" rel="noopener">
                            <i class="fas fa-file-pdf text-danger me-2"></i> Ekspor PDF Lengkap
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table" id="dashboardReportTable" data-custom-pagination="true">
            <thead>
                <tr>
                    <th style="width: 44px;" class="ps-4 text-center">
                        <input type="checkbox" class="select-all-check" id="selectAllDashboard" title="Pilih Semua di Halaman Ini">
                    </th>
                    <th style="width: 55px;">No</th>
                    <th>Foto &amp; Deskripsi</th>
                    <th>Bulan / Input</th>
                    <th>Lokasi Area</th>
                    <th>Welder</th>
                    <th>Status</th>
                    <th class="text-center pe-4" style="min-width: 210px;">Aksi</th>
                </tr>
            </thead>
            <tbody id="dashboardReportTbody">
                <?php if (!empty($requests)): ?>
                    <?php $no = 1; foreach ($requests as $req):
                        $st = $req['status'] ?? 'Draft';
                        $statusCategory = 'menunggu';
                        if (in_array($st, ['Ditugaskan', 'Dalam Proses', 'Progress'], true)) {
                            $statusCategory = 'proses';
                        } elseif (in_array($st, ['Selesai', 'Ditutup', 'Approved'], true)) {
                            $statusCategory = 'selesai';
                        }
                        $photoUrl = Security::imageUrlOrFallback($req['photo'] ?? '', '');
                    ?>
                        <tr data-id="<?= (int) ($req['id'] ?? 0) ?>"
                            data-status-category="<?= $statusCategory ?>"
                            data-search-text="<?= Security::e(strtolower(($req['description'] ?? '') . ' ' . ($req['lokasi'] ?? '') . ' ' . ($req['month'] ?? '') . ' ' . ($req['welder_nama'] ?? '') . ' ' . ($req['user_nama'] ?? '') . ' ' . $st)) ?>">
                            <td class="ps-4 text-center">
                                <input type="checkbox" class="row-select-check" value="<?= (int) ($req['id'] ?? 0) ?>">
                            </td>
                            <td class="text-muted fw-bold row-number"><?= $no++ ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <?php if ($photoUrl !== ''): ?>
                                        <img src="<?= Security::e($photoUrl) ?>"
                                            alt="Foto Kerusakan" class="table-img-thumb js-lightbox"
                                            data-src="<?= Security::e($photoUrl) ?>"
                                            data-title="<?= Security::e($req['description'] ?? 'Foto Kerusakan') ?>"
                                            data-subtitle="<?= Security::e($req['lokasi'] ?? '') ?>">
                                    <?php else: ?>
                                        <div class="d-flex align-items-center justify-content-center bg-light rounded text-muted flex-shrink-0"
                                            style="width: 46px; height: 46px; border: 1.5px solid var(--ind-border);">
                                            <i class="fas fa-image" style="opacity: 0.55;"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="d-flex flex-column" style="max-width: 240px;">
                                        <span class="fw-bold text-truncate" title="<?= Security::e($req['description'] ?? '-') ?>">
                                            <?= Security::e($req['description'] ?? '-') ?>
                                        </span>
                                        <div class="d-flex align-items-center gap-2 mt-1">
                                            <span class="text-muted small">REP-<?= str_pad((string) $req['id'], 5, '0', STR_PAD_LEFT) ?></span>
                                            <span class="badge bg-light text-dark border px-2 py-0" style="font-size: 0.68rem;">Qty: <?= (int) ($req['qty'] ?? 1) ?></span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex flex-column">
                                    <span class="fw-semibold small"><?= Security::e($req['month'] ?? '-') ?></span>
                                    <span class="text-muted" style="font-size: 0.74rem;">
                                        <?= !empty($req['created_at']) ? date('d/m/Y H:i', strtotime($req['created_at'])) : '-' ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="text-muted small">
                                    <i class="fas fa-map-marker-alt text-danger me-1"></i><?= Security::e($req['lokasi'] ?: '-') ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($req['welder_nama'])): ?>
                                    <span class="badge bg-light border text-dark">
                                        <i class="fas fa-hard-hat text-warning me-1"></i><?= Security::e($req['welder_nama']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-light border text-danger">Belum Ada</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= Security::badgeClass($st) ?>"><?= Security::e($st) ?></span>
                            </td>
                            <td class="text-center pe-4">
                                <div class="d-inline-flex gap-1 flex-wrap justify-content-center">
                                    <button type="button" class="btn btn-sm btn-outline-dark admin-detail-btn"
                                        data-id="<?= (int) $req['id'] ?>" title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-success update-status-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                        data-status="<?= Security::e($req['status'] ?? '') ?>"
                                        data-remark="<?= Security::e($req['remark'] ?? '') ?>"
                                        title="Ubah Status">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary assign-welder-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                        data-welder-id="<?= (int) ($req['welder_id'] ?? 0) ?>"
                                        title="Tugaskan Welder">
                                        <i class="fas fa-hard-hat"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-info edit-report-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                        data-month="<?= Security::e($req['month'] ?? '') ?>"
                                        data-qty="<?= (int) ($req['qty'] ?? 1) ?>"
                                        data-keperluan="<?= Security::e($req['keperluan'] ?? '') ?>"
                                        data-lokasi="<?= Security::e($req['lokasi'] ?? '') ?>"
                                        data-status="<?= Security::e($req['status'] ?? '') ?>"
                                        data-welder-id="<?= (int) ($req['welder_id'] ?? 0) ?>"
                                        data-remark="<?= Security::e($req['remark'] ?? '') ?>"
                                        data-photo="<?= Security::e($photoUrl) ?>"
                                        title="Edit Detail">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary photo-report-btn"
                                        data-id="<?= (int) $req['id'] ?>" title="Ganti Foto">
                                        <i class="fas fa-camera"></i>
                                    </button>
                                    <a class="btn btn-sm btn-outline-danger"
                                        href="<?= BASEURL ?>/generate_pdf.php?id=<?= (int) $req['id'] ?>"
                                        target="_blank" rel="noopener" title="Unduh PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-danger delete-report-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                        title="Hapus Laporan">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr class="no-data-row">
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fas fa-folder-open d-block mb-3" style="font-size: 2.5rem; opacity: 0.3;"></i>
                            <div class="fw-semibold">Belum Ada Data Laporan Fabrikasi</div>
                            <small class="text-muted">Klik tombol "Tambah Laporan" untuk membuat data baru.</small>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="table-pagination-nav" id="dashboardPaginationNav">
        <div class="table-pagination-info" id="dashboardPaginationInfo">Menampilkan <b>0</b> entri</div>
        <ul class="custom-pagination" id="dashboardPaginationList"></ul>
    </div>
</div>

<?php require dirname(__DIR__) . '/templates/report_modals.php'; ?>

<script src="<?= ASSETS ?>/js/admin-requests.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart !== 'undefined') {
        Chart.defaults.color = '#0F172A';
        Chart.defaults.font.family = "'Inter', sans-serif";

        const ctxMonthly = document.getElementById('monthlyChart')?.getContext('2d');
        if (ctxMonthly) {
            new Chart(ctxMonthly, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_keys($monthCounts)) ?>,
                    datasets: [{
                        label: 'Jumlah Permohonan',
                        data: <?= json_encode(array_values($monthCounts)) ?>,
                        backgroundColor: '#059669',
                        borderRadius: 6,
                        barPercentage: 0.55
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#E2E8F0' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        const ctxStatus = document.getElementById('statusChart')?.getContext('2d');
        if (ctxStatus) {
            new Chart(ctxStatus, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode(array_keys($statusCounts)) ?>,
                    datasets: [{
                        data: <?= json_encode(array_values($statusCounts)) ?>,
                        backgroundColor: ['#F59E0B', '#6366F1', '#059669'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: { legend: { position: 'bottom', labels: { padding: 18, usePointStyle: true } } }
                }
            });
        }
    }

    initAdminRequestsPage({
        baseUrl: '<?= BASEURL ?>',
        tbodySelector: '#dashboardReportTbody',
        searchSelector: '#searchDashboardReport',
        filterTabsSelector: '#statusFilterTabs .filter-tab-btn',
        paginationListSelector: '#dashboardPaginationList',
        paginationInfoSelector: '#dashboardPaginationInfo',
        totalCountSelector: '#totalDataCount',
        selectAllSelector: '#selectAllDashboard',
        rowCheckboxSelector: '.row-select-check',
        bulkBarSelector: '#bulkActionsBarDashboard',
        selectedBadgeSelector: '#selectedCountBadgeDashboard',
        bulkDeleteSelector: '#btnBulkDeleteDashboard',
        bulkCancelSelector: '#btnBulkCancelDashboard',
        colspan: 8
    });
});
</script>
