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
require_once dirname(__DIR__) . '/templates/request_thumbs.php';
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
            <span class="stat-value" id="statTotal"><?= $totalPermohonan ?></span>
            <span class="stat-label">Total Permohonan</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber"><i class="fas fa-hourglass-half"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="statMenunggu"><?= $totalPending ?></span>
            <span class="stat-label">Menunggu Proses</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon purple"><i class="fas fa-cogs"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="statProses"><?= $totalProgress ?></span>
            <span class="stat-label">Sedang Dikerjakan</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fas fa-check-double"></i></div>
        <div class="stat-info">
            <span class="stat-value" id="statSelesai"><?= $totalSelesai ?></span>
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
                <span class="live-sync-pill" id="adminLiveSyncPill" title="Data otomatis diperbarui tanpa refresh">
                    <span class="live-sync-dot"></span>
                    <span class="live-sync-text">Live • <?= Security::formatDateTime(Security::nowDateTime(), '-', true) ?></span>
                </span>
                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 btn-open-crud-history" style="font-size: 0.72rem; border-radius: 999px;">
                    <i class="fas fa-history"></i> Riwayat CRUD
                </button>
            </div>
        </div>

        <div class="table-toolbar w-100 w-md-auto justify-content-md-end">
            <div class="filter-tabs" id="statusFilterTabs">
                <button type="button" class="filter-tab-btn active" data-filter="all">Semua</button>
                <button type="button" class="filter-tab-btn" data-filter="menunggu">Menunggu</button>
                <button type="button" class="filter-tab-btn" data-filter="proses">Proses</button>
                <button type="button" class="filter-tab-btn" data-filter="selesai">Selesai</button>
            </div>

            <div class="table-search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" class="form-control" id="searchDashboardReport" placeholder="Cari laporan, area...">
            </div>

            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="height: 31px; font-size: 0.78rem;">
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
        <table class="table table-compact" id="dashboardReportTable" data-custom-pagination="true">
            <thead>
                <tr>
                    <th class="col-check">
                        <input type="checkbox" class="select-all-check" id="selectAllDashboard" title="Pilih Semua di Halaman Ini">
                    </th>
                    <th class="col-no">No</th>
                    <th class="col-report">Laporan &amp; Area</th>
                    <th class="col-time" title="D = Dibuat, U = Diperbarui (WIB)">Waktu (D / U)</th>
                    <th class="col-welder">Welder</th>
                    <th class="col-status">Status</th>
                    <th class="col-actions">Aksi</th>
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
                        $resultPhotoUrl = Security::imageUrlOrFallback($req['result_photo'] ?? '', '');
                        $createdFmt = Security::formatDateTime($req['created_at'] ?? null);
                        $updatedFmt = Security::formatDateTime($req['updated_at'] ?? ($req['created_at'] ?? null));
                        $statusUpdFmt = Security::formatDateTime($req['status_updated_at'] ?? ($req['updated_at'] ?? ($req['created_at'] ?? null)));
                    ?>
                        <tr data-id="<?= (int) ($req['id'] ?? 0) ?>"
                            data-status-category="<?= $statusCategory ?>"
                            data-search-text="<?= Security::e(strtolower(($req['description'] ?? '') . ' ' . ($req['lokasi'] ?? '') . ' ' . ($req['month'] ?? '') . ' ' . ($req['welder_nama'] ?? '') . ' ' . ($req['user_nama'] ?? '') . ' ' . $st . ' REP-' . str_pad((string) $req['id'], 5, '0', STR_PAD_LEFT))) ?>">
                            <td class="col-check">
                                <input type="checkbox" class="row-select-check" value="<?= (int) ($req['id'] ?? 0) ?>">
                            </td>
                            <td class="col-no text-muted fw-semibold row-number"><?= $no++ ?></td>
                            <td class="col-report">
                                <div class="report-cell">
                                    <?= render_request_thumbs($photoUrl, $resultPhotoUrl, (string) ($req['description'] ?? ''), (string) ($req['lokasi'] ?? '')) ?>
                                    <div class="report-cell-body">
                                        <span class="report-title" title="<?= Security::e($req['description'] ?? '-') ?>">
                                            <?= Security::e($req['description'] ?? '-') ?>
                                        </span>
                                        <div class="report-meta">
                                            <span class="report-meta-code">REP-<?= str_pad((string) $req['id'], 5, '0', STR_PAD_LEFT) ?></span>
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
                                    <span class="welder-pill is-empty">Belum Ada</span>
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
                                    <button type="button" class="btn btn-outline-dark btn-icon-sq admin-detail-btn"
                                        data-id="<?= (int) $req['id'] ?>" title="Lihat Detail &amp; Riwayat">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-success btn-icon-sq update-status-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                        data-status="<?= Security::e($req['status'] ?? '') ?>"
                                        data-remark="<?= Security::e($req['remark'] ?? '') ?>"
                                        title="Ubah Status">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-primary btn-icon-sq assign-welder-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                        data-welder-id="<?= (int) ($req['welder_id'] ?? 0) ?>"
                                        title="Tugaskan Welder">
                                        <i class="fas fa-hard-hat"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-info btn-icon-sq edit-report-btn"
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
                                        data-result-photo="<?= Security::e($resultPhotoUrl) ?>"
                                        data-created-at-full="<?= Security::e(Security::formatDateTime($req['created_at'] ?? null, '-', true)) ?>"
                                        data-updated-at-full="<?= Security::e(Security::formatDateTime($req['updated_at'] ?? ($req['created_at'] ?? null), '-', true)) ?>"
                                        title="Edit Laporan">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-icon-sq photo-report-btn"
                                        data-id="<?= (int) $req['id'] ?>"
                                        data-desc="<?= Security::e($req['description'] ?? '') ?>"
                                        data-photo="<?= Security::e($photoUrl) ?>"
                                        data-result-photo="<?= Security::e($resultPhotoUrl) ?>"
                                        title="Kelola Foto Request &amp; Hasil">
                                        <i class="fas fa-camera"></i>
                                    </button>
                                    <a class="btn btn-outline-danger btn-icon-sq"
                                        href="<?= BASEURL ?>/generate_pdf.php?id=<?= (int) $req['id'] ?>"
                                        target="_blank" rel="noopener" title="Unduh PDF">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger btn-icon-sq delete-report-btn"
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
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fas fa-folder-open d-block mb-3" style="font-size: 2.2rem; opacity: 0.3;"></i>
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
    let monthlyChart = null;
    let statusChart = null;

    if (typeof Chart !== 'undefined') {
        Chart.defaults.color = '#0F172A';
        Chart.defaults.font.family = "'Inter', sans-serif";

        const ctxMonthly = document.getElementById('monthlyChart')?.getContext('2d');
        if (ctxMonthly) {
            monthlyChart = new Chart(ctxMonthly, {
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
            statusChart = new Chart(ctxStatus, {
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
        mode: 'dashboard',
        liveIndicatorSelector: '#adminLiveSyncPill',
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
        colspan: 7,
        onStatsUpdate: function (stats, chart) {
            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = String(val ?? 0); };
            setTxt('statTotal', stats.total);
            setTxt('statMenunggu', stats.menunggu);
            setTxt('statProses', stats.proses);
            setTxt('statSelesai', stats.selesai);

            if (chart && monthlyChart) {
                monthlyChart.data.labels = chart.month_labels || [];
                monthlyChart.data.datasets[0].data = chart.month_values || [];
                monthlyChart.update('none');
            }
            if (chart && statusChart) {
                statusChart.data.labels = chart.status_labels || ['Menunggu', 'Proses', 'Selesai'];
                statusChart.data.datasets[0].data = chart.status_values || [stats.menunggu, stats.proses, stats.selesai];
                statusChart.update('none');
            }
        }
    });
});
</script>
