<?php
$latestNews = $latest_news ?? [];
$recentRequests = $recent_requests ?? [];
$activeWelders = $active_welders ?? [];
$isLoggedIn = !empty($_SESSION['is_logged_in']);
$role = $_SESSION['role'] ?? '';
$dashboardPath = $role === 'admin' ? 'admin' : ($role === 'welder' ? 'welder' : 'dashboard');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ASTOFABRIKASI — Portal Manajemen Fabrikasi KPP Mining</title>
    <meta name="description"
        content="Portal manajemen permohonan fabrikasi industri ASTOFABRIKASI. Kelola permintaan, pantau status, dan koordinasi welder dalam satu platform.">

    <link rel="icon" type="image/png" href="<?= ASSETS ?>/img/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSETS ?>/css/public.css">
</head>

<body class="landing-body">

    <!-- 1) Navbar -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="<?= BASEURL ?>">
                <img src="<?= ASSETS ?>/img/logo.png" alt="Logo KPP Mining" class="brand-logo-img">
                <span class="brand-divider d-none d-sm-block"></span>
                <div>
                    <div class="brand-text">ASTO<span>FABRIKASI</span></div>
                    <span class="brand-sub d-none d-sm-block">Plant &amp; Fabrication Portal</span>
                </div>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <i class="fas fa-bars text-dark fs-5"></i>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto gap-1">
                    <li class="nav-item">
                        <a class="nav-link" href="#berita">Berita Acara</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#laporan">Laporan Terbaru</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#tim">Tim Welder</a>
                    </li>
                </ul>
                <div class="d-flex mt-3 mt-lg-0 gap-2">
                    <?php if ($isLoggedIn): ?>
                        <a href="<?= BASEURL ?>/<?= $dashboardPath ?>" class="btn-primary-asto">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?= BASEURL ?>/auth/login" class="btn-primary-asto">
                            <i class="fas fa-sign-in-alt"></i> Masuk Portal
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- 2) Hero Section -->
    <section class="hero" id="hero" style="background-image: url('<?= ASSETS ?>/img/b2.jpg');">
        <div class="hero-overlay"></div>
        <div class="hero-content" data-aos="fade-up" data-aos-duration="800">
            <div class="hero-badge">
                <i class="fas fa-circle" style="font-size: 8px; color: #34d399;"></i> Sistem Pelaporan Fabrikasi Real-Time
            </div>
            <h1>Manajemen Fabrikasi <span>Modern &amp; Terintegrasi</span></h1>
            <p>Kelola permohonan perbaikan, pantau progres pengerjaan harian, dan koordinasikan tenaga ahli las dalam satu platform resmi KPP Mining.</p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="<?= BASEURL ?>/<?= $isLoggedIn ? $dashboardPath : 'auth/login' ?>" class="btn-primary-asto px-4 py-3 fs-6">
                    <?= $isLoggedIn ? 'Buka Dashboard Saya' : 'Mulai Sekarang' ?> <i class="fas fa-arrow-right"></i>
                </a>
                <a href="#laporan" class="btn btn-outline-light px-4 py-3 rounded-3 fw-semibold">
                    <i class="fas fa-clipboard-list me-2"></i> Lihat Laporan
                </a>
            </div>

            <div class="hero-stats">
                <div class="hero-stat-item">
                    <span class="hero-stat-value"><?= count($recentRequests) ?>+</span>
                    <span class="hero-stat-label">Laporan Terbaru</span>
                </div>
                <div class="hero-stat-item">
                    <span class="hero-stat-value"><?= count($activeWelders) ?></span>
                    <span class="hero-stat-label">Welder Aktif</span>
                </div>
                <div class="hero-stat-item">
                    <span class="hero-stat-value"><?= count($latestNews) ?></span>
                    <span class="hero-stat-label">Berita Terpublikasi</span>
                </div>
            </div>
        </div>
    </section>

    <!-- 3) Berita Acara Section -->
    <section class="page-section" id="berita">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-eyebrow">Informasi Terkini</span>
                <h2>Berita &amp; Informasi Terbaru</h2>
                <p>Ikuti perkembangan proyek, informasi keselamatan kerja, serta prosedur terbaru dari Asto Fabrikasi.</p>
            </div>
            <div class="row g-4 justify-content-center">
                <?php if (!empty($latestNews)): ?>
                    <?php $delay = 50;
                    foreach ($latestNews as $news):
                        $thumbUrl = Security::imageUrlOrFallback($news['thumbnail'] ?? '', '');
                        $pubDate = !empty($news['published_at']) ? $news['published_at'] : ($news['created_at'] ?? 'now');
                    ?>
                        <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
                            <article class="custom-card">
                                <?php if ($thumbUrl !== ''): ?>
                                    <div class="card-img-wrap">
                                        <img src="<?= Security::e($thumbUrl) ?>"
                                            alt="<?= Security::e($news['title']) ?>"
                                            class="card-img js-lightbox"
                                            data-src="<?= Security::e($thumbUrl) ?>"
                                            data-title="<?= Security::e($news['title']) ?>"
                                            data-subtitle="<?= Security::e($news['category'] ?: 'Berita Fabrikasi') ?>">
                                        <span class="img-zoom-pill"><i class="fas fa-search-plus me-1"></i> Perbesar</span>
                                    </div>
                                <?php endif; ?>
                                <div class="card-content">
                                    <span class="card-category"><?= Security::e($news['category'] ?: 'Informasi') ?></span>
                                    <h3 class="card-title"><?= Security::e($news['title']) ?></h3>
                                    <p class="card-desc"><?= Security::e($news['summary'] ?: mb_strimwidth(strip_tags($news['content'] ?? ''), 0, 140, '...')) ?></p>
                                    <div class="card-meta">
                                        <span><i class="far fa-clock me-1"></i><?= date('d M Y', strtotime($pubDate)) ?></span>
                                        <a href="<?= BASEURL ?>/news/read/<?= urlencode($news['slug']) ?>"
                                            class="text-success text-decoration-none fw-bold">
                                            Baca Selengkapnya <i class="fas fa-angle-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </div>
                        <?php $delay = min($delay + 75, 250);
                    endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="far fa-newspaper mb-3" style="font-size: 2.75rem; color: #cbd5e1;"></i>
                        <h5 class="text-muted">Belum Ada Berita</h5>
                        <p class="text-muted small">Informasi terbaru akan tampil di sini secara otomatis setelah dipublikasikan.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 4) Laporan Terbaru Section -->
    <section class="page-section bg-light-alt" id="laporan">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-eyebrow">Transparansi Pekerjaan</span>
                <h2>Laporan Fabrikasi Terbaru</h2>
                <p>Tinjau ringkasan singkat permohonan dan progres fabrikasi yang tercatat di sistem.</p>
            </div>
            <div class="row g-4 justify-content-center">
                <?php if (!empty($recentRequests)): ?>
                    <?php $delay = 50;
                    foreach ($recentRequests as $card):
                        $cardStatus = $card['status'] ?? 'Draft';
                        $stLower = strtolower($cardStatus);
                        $sClass = in_array($stLower, ['approved', 'selesai', 'ditutup'], true)
                            ? 'status-approved'
                            : (in_array($stLower, ['ditugaskan', 'dalam proses', 'progress'], true)
                                ? 'status-process'
                                : (in_array($stLower, ['diajukan', 'pending', 'open', 'diverifikasi'], true) ? 'status-pending' : 'status-other'));
                        $reqPhotoUrl = Security::imageUrlOrFallback($card['photo'] ?? '', '');
                        $resPhotoUrl = Security::imageUrlOrFallback($card['result_photo'] ?? '', '');
                    ?>
                        <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
                            <div class="custom-card report-card-btn" style="cursor: pointer;"
                                data-id="<?= (int) ($card['id'] ?? 0) ?>"
                                data-description="<?= Security::e($card['description'] ?? '-') ?>"
                                data-month="<?= Security::e($card['month'] ?? '-') ?>"
                                data-lokasi="<?= Security::e($card['lokasi'] ?? '-') ?>"
                                data-qty="<?= (int) ($card['qty'] ?? 1) ?>"
                                data-status="<?= Security::e($cardStatus) ?>"
                                data-status-class="<?= Security::e($sClass) ?>"
                                data-welder="<?= Security::e($card['welder_nama'] ?? 'Belum ditugaskan') ?>"
                                data-photo="<?= Security::e($reqPhotoUrl) ?>"
                                data-result-photo="<?= Security::e($resPhotoUrl) ?>"
                                data-created-at="<?= Security::e(Security::formatDateTime($card['created_at'] ?? null, '-', true)) ?>"
                                data-status-updated-at="<?= Security::e(Security::formatDateTime($card['status_updated_at'] ?? ($card['updated_at'] ?? ($card['created_at'] ?? null)), '-', true)) ?>">

                                <?php if ($reqPhotoUrl !== '' && $resPhotoUrl !== ''): ?>
                                    <div class="card-img-wrap card-img-split" style="height: 175px;">
                                        <div class="card-img-slot">
                                            <img src="<?= Security::e($reqPhotoUrl) ?>"
                                                alt="Foto Request"
                                                class="card-img js-lightbox"
                                                data-src="<?= Security::e($reqPhotoUrl) ?>"
                                                data-title="<?= Security::e(($card['description'] ?? 'Laporan') . ' — Foto Request') ?>"
                                                data-subtitle="<?= Security::e($card['lokasi'] ?? '') ?>">
                                            <span class="img-role-badge img-role-req">Request</span>
                                            <span class="img-zoom-pill"><i class="fas fa-search-plus"></i></span>
                                        </div>
                                        <div class="card-img-slot">
                                            <img src="<?= Security::e($resPhotoUrl) ?>"
                                                alt="Foto Hasil Pengerjaan"
                                                class="card-img js-lightbox"
                                                data-src="<?= Security::e($resPhotoUrl) ?>"
                                                data-title="<?= Security::e(($card['description'] ?? 'Laporan') . ' — Foto Hasil Pengerjaan') ?>"
                                                data-subtitle="<?= Security::e($card['lokasi'] ?? '') ?>">
                                            <span class="img-role-badge img-role-res">Hasil</span>
                                            <span class="img-zoom-pill"><i class="fas fa-search-plus"></i></span>
                                        </div>
                                    </div>
                                <?php elseif ($reqPhotoUrl !== ''): ?>
                                    <div class="card-img-wrap" style="height: 175px;">
                                        <img src="<?= Security::e($reqPhotoUrl) ?>"
                                            alt="Foto Request"
                                            class="card-img js-lightbox"
                                            data-src="<?= Security::e($reqPhotoUrl) ?>"
                                            data-title="<?= Security::e(($card['description'] ?? 'Laporan') . ' — Foto Request') ?>"
                                            data-subtitle="<?= Security::e($card['lokasi'] ?? '') ?>">
                                        <span class="img-role-badge img-role-req">Request</span>
                                        <span class="img-zoom-pill"><i class="fas fa-search-plus me-1"></i> Perbesar</span>
                                    </div>
                                <?php elseif ($resPhotoUrl !== ''): ?>
                                    <div class="card-img-wrap" style="height: 175px;">
                                        <img src="<?= Security::e($resPhotoUrl) ?>"
                                            alt="Foto Hasil Pengerjaan"
                                            class="card-img js-lightbox"
                                            data-src="<?= Security::e($resPhotoUrl) ?>"
                                            data-title="<?= Security::e(($card['description'] ?? 'Laporan') . ' — Foto Hasil Pengerjaan') ?>"
                                            data-subtitle="<?= Security::e($card['lokasi'] ?? '') ?>">
                                        <span class="img-role-badge img-role-res">Hasil</span>
                                        <span class="img-zoom-pill"><i class="fas fa-search-plus me-1"></i> Perbesar</span>
                                    </div>
                                <?php endif; ?>
                                <div class="card-content">
                                    <span class="card-category">
                                        <i class="fas fa-map-marker-alt me-1"></i><?= Security::e($card['lokasi'] ?: 'Area Workshop') ?>
                                    </span>
                                    <h3 class="card-title"><?= Security::e($card['description'] ?? 'Laporan Fabrikasi') ?></h3>
                                    <div class="d-flex align-items-center justify-content-between text-muted small mb-1">
                                        <span><i class="far fa-calendar-alt me-1"></i><?= Security::e($card['month'] ?? '-') ?></span>
                                        <span><i class="fas fa-cubes me-1"></i>Qty: <?= (int) ($card['qty'] ?? 1) ?></span>
                                    </div>
                                    <div class="text-muted mb-2" style="font-size: 0.72rem; font-variant-numeric: tabular-nums;">
                                        <i class="far fa-clock me-1"></i><?= Security::formatDateTime($card['created_at'] ?? null, '-', true) ?>
                                    </div>
                                    <div class="card-meta">
                                        <span class="status-badge <?= $sClass ?>"><?= Security::e($cardStatus) ?></span>
                                        <span class="text-muted small fw-semibold">#REQ-<?= str_pad((string) ($card['id'] ?? 0), 4, '0', STR_PAD_LEFT) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php $delay = min($delay + 75, 250);
                    endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="far fa-clipboard mb-3" style="font-size: 2.75rem; color: #cbd5e1;"></i>
                        <h5 class="text-muted">Belum Ada Laporan Fabrikasi</h5>
                        <p class="text-muted small">Permohonan baru yang diajukan melalui dashboard akan otomatis muncul di sini.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 5) Tim Welder Section -->
    <section class="page-section" id="tim">
        <div class="container">
            <div class="section-header" data-aos="fade-up">
                <span class="section-eyebrow">Tenaga Ahli</span>
                <h2>Tim Welder Aktif</h2>
                <p>Ahli las profesional yang memastikan setiap sambungan solid dan memenuhi standar keselamatan kerja.</p>
            </div>
            <div class="row g-4 justify-content-center">
                <?php if (!empty($activeWelders)): ?>
                    <?php $delay = 50;
                    foreach ($activeWelders as $welder):
                        $welderPhoto = Security::imageUrlOrFallback($welder['foto'] ?? '', '');
                    ?>
                        <div class="col-sm-6 col-md-4 col-lg-3" data-aos="fade-up" data-aos-delay="<?= $delay ?>">
                            <article class="custom-card text-center">
                                <?php if ($welderPhoto !== ''): ?>
                                    <div class="card-img-wrap" style="height: 210px;">
                                        <img src="<?= Security::e($welderPhoto) ?>"
                                            alt="<?= Security::e($welder['nama']) ?>"
                                            class="card-img js-lightbox"
                                            data-src="<?= Security::e($welderPhoto) ?>"
                                            data-title="<?= Security::e($welder['nama']) ?>"
                                            data-subtitle="Teknisi Las Aktif — KPP Mining">
                                        <span class="img-zoom-pill"><i class="fas fa-search-plus me-1"></i> Perbesar</span>
                                    </div>
                                <?php endif; ?>
                                <div class="card-content py-3">
                                    <h3 class="card-title mb-2" style="font-size: 1rem;"><?= Security::e($welder['nama']) ?></h3>
                                    <div>
                                        <span class="badge rounded-pill" style="background: var(--primary-light); color: var(--primary-dark); font-size: 0.74rem;">
                                            <i class="fas fa-hard-hat me-1"></i> Teknisi Las Aktif
                                        </span>
                                    </div>
                                </div>
                            </article>
                        </div>
                        <?php $delay = min($delay + 60, 240);
                    endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="fas fa-users mb-3" style="font-size: 2.75rem; color: #cbd5e1;"></i>
                        <h5 class="text-muted">Belum Ada Data Welder Aktif</h5>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 6) Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-logo-badge">
                <img src="<?= ASSETS ?>/img/logo.png" alt="Logo KPP Mining">
                <div class="footer-logo-text">ASTO<span>FABRIKASI</span></div>
            </div>
            <p class="footer-text">Platform solusi manajemen laporan fabrikasi dan perbaikan yang cepat, ringkas, dan terpercaya bagi operasional KPP Mining.</p>
            <div class="footer-bottom">
                &copy; <?= date('Y') ?> ASTO FABRIKASI &bull; KPP Mining (member of ASTRA). All Rights Reserved.
            </div>
        </div>
    </footer>

    <!-- Modal Detail Laporan Publik -->
    <div class="modal fade" id="publicReportDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 16px; border: none; overflow: hidden;">
                <div class="modal-header bg-light border-bottom">
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="fas fa-file-invoice me-2 text-success"></i> Detail Laporan <span id="pubRepId" class="text-muted"></span>
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-2 mb-3 d-none" id="pubRepImagesRow">
                        <div class="col-12 d-none" id="pubRepPhotoWrap">
                            <span class="badge bg-light text-dark border mb-1"><i class="fas fa-clipboard-list text-primary me-1"></i> Foto Request</span>
                            <div class="position-relative">
                                <img src="" id="pubRepPhoto" alt="Foto Request"
                                    class="w-100 rounded-3 border js-lightbox"
                                    style="height: 195px; object-fit: cover;" title="Klik untuk memperbesar">
                                <span class="img-zoom-pill" style="opacity: 1;"><i class="fas fa-search-plus"></i></span>
                            </div>
                        </div>
                        <div class="col-12 d-none" id="pubRepResultPhotoWrap">
                            <span class="badge bg-light text-success border mb-1"><i class="fas fa-check-circle text-success me-1"></i> Foto Hasil Pengerjaan</span>
                            <div class="position-relative">
                                <img src="" id="pubRepResultPhoto" alt="Foto Hasil Pengerjaan"
                                    class="w-100 rounded-3 border js-lightbox"
                                    style="height: 195px; object-fit: cover;" title="Klik untuk memperbesar">
                                <span class="img-zoom-pill" style="opacity: 1;"><i class="fas fa-search-plus"></i></span>
                            </div>
                        </div>
                    </div>
                    <dl class="row mb-0" style="font-size: 0.92rem;">
                        <dt class="col-sm-4 text-muted mb-2">Pekerjaan</dt>
                        <dd class="col-sm-8 fw-semibold mb-2" id="pubRepDesc">-</dd>

                        <dt class="col-sm-4 text-muted mb-2">Lokasi</dt>
                        <dd class="col-sm-8 mb-2" id="pubRepLokasi">-</dd>

                        <dt class="col-sm-4 text-muted mb-2">Bulan / Qty</dt>
                        <dd class="col-sm-8 mb-2"><span id="pubRepMonth">-</span> &bull; <span id="pubRepQty">1</span> unit</dd>

                        <dt class="col-sm-4 text-muted mb-2">Welder</dt>
                        <dd class="col-sm-8 mb-2"><span class="badge bg-light text-dark border" id="pubRepWelder">-</span></dd>

                        <dt class="col-sm-4 text-muted mb-2">Status</dt>
                        <dd class="col-sm-8 mb-2"><span class="status-badge" id="pubRepStatus">-</span></dd>

                        <dt class="col-sm-4 text-muted mb-2">Waktu Dibuat</dt>
                        <dd class="col-sm-8 mb-2" id="pubRepCreatedAt" style="font-variant-numeric: tabular-nums;">-</dd>

                        <dt class="col-sm-4 text-muted mb-0">Update Status</dt>
                        <dd class="col-sm-8 mb-0" id="pubRepStatusUpdatedAt" style="font-variant-numeric: tabular-nums;">-</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <?php require dirname(__DIR__) . '/templates/lightbox_modal.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="<?= ASSETS ?>/js/app.js"></script>
    <script>
        AOS.init({ once: true, offset: 30, duration: 700 });

        document.querySelectorAll('.report-card-btn').forEach(function (card) {
            card.addEventListener('click', function (e) {
                if (e.target.closest('.js-lightbox')) return;
                document.getElementById('pubRepId').textContent = '#REQ-' + String(card.dataset.id || '0').padStart(4, '0');
                const imgRow = document.getElementById('pubRepImagesRow');
                const photoWrap = document.getElementById('pubRepPhotoWrap');
                const photoImg = document.getElementById('pubRepPhoto');
                const resultWrap = document.getElementById('pubRepResultPhotoWrap');
                const resultImg = document.getElementById('pubRepResultPhoto');

                const reqUrl = card.dataset.photo || '';
                const resUrl = card.dataset.resultPhoto || '';

                if (reqUrl) {
                    photoImg.src = reqUrl;
                    photoImg.dataset.src = reqUrl;
                    photoImg.dataset.title = (card.dataset.description || 'Laporan') + ' — Foto Request';
                    photoWrap.classList.remove('d-none');
                    photoWrap.className = resUrl ? 'col-6' : 'col-12';
                } else {
                    photoImg.src = '';
                    photoWrap.classList.add('d-none');
                }

                if (resUrl) {
                    resultImg.src = resUrl;
                    resultImg.dataset.src = resUrl;
                    resultImg.dataset.title = (card.dataset.description || 'Laporan') + ' — Foto Hasil Pengerjaan';
                    resultWrap.classList.remove('d-none');
                    resultWrap.className = reqUrl ? 'col-6' : 'col-12';
                } else {
                    resultImg.src = '';
                    resultWrap.classList.add('d-none');
                }

                if (reqUrl || resUrl) {
                    imgRow.classList.remove('d-none');
                } else {
                    imgRow.classList.add('d-none');
                }

                document.getElementById('pubRepDesc').textContent = card.dataset.description || '-';
                document.getElementById('pubRepLokasi').textContent = card.dataset.lokasi || '-';
                document.getElementById('pubRepMonth').textContent = card.dataset.month || '-';
                document.getElementById('pubRepQty').textContent = card.dataset.qty || '1';
                document.getElementById('pubRepWelder').textContent = card.dataset.welder || 'Belum ditugaskan';

                const statusEl = document.getElementById('pubRepStatus');
                statusEl.textContent = card.dataset.status || '-';
                statusEl.className = 'status-badge ' + (card.dataset.statusClass || 'status-other');
                const crEl = document.getElementById('pubRepCreatedAt');
                if (crEl) crEl.textContent = card.dataset.createdAt || '-';
                const suEl = document.getElementById('pubRepStatusUpdatedAt');
                if (suEl) suEl.textContent = card.dataset.statusUpdatedAt || '-';

                bootstrap.Modal.getOrCreateInstance(document.getElementById('publicReportDetailModal')).show();
            });
        });

        const sections = document.querySelectorAll('.page-section');
        const navLinks = document.querySelectorAll('.navbar-nav .nav-link');
        window.addEventListener('scroll', () => {
            let current = '';
            sections.forEach(section => {
                if (window.scrollY >= section.offsetTop - 120) {
                    current = section.getAttribute('id');
                }
            });
            navLinks.forEach(link => {
                link.classList.toggle('active', link.getAttribute('href') === `#${current}`);
            });
        });
    </script>
</body>

</html>
