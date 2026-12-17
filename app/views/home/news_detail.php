<?php
$news = $news ?? null;
$page_title = $page_title ?? 'Berita';
$thumbUrl = $news ? Security::imageUrlOrFallback($news['thumbnail'] ?? '', '') : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Security::e($page_title) ?> — ASTOFABRIKASI</title>
    <link rel="icon" type="image/png" href="<?= ASSETS ?>/img/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= ASSETS ?>/css/public.css">
    <style>
        .news-wrap { max-width: 860px; margin: 96px auto 72px; padding: 0 16px; }
        .news-article-card { background: #fff; border-radius: 20px; border: 1px solid var(--border-color); padding: 32px; box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04); }
        .news-hero { width: 100%; max-height: 420px; object-fit: cover; border-radius: 14px; }
        .news-body { white-space: pre-wrap; line-height: 1.85; color: #334155; font-size: 1rem; }
        @media (max-width: 768px) { .news-article-card { padding: 20px; } }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container">
            <a class="navbar-brand" href="<?= BASEURL ?>">
                <img src="<?= ASSETS ?>/img/logo.png" alt="Logo KPP Mining" class="brand-logo-img">
                <span class="brand-divider d-none d-sm-block"></span>
                <div class="brand-text">ASTO<span>FABRIKASI</span></div>
            </a>
            <a href="<?= BASEURL ?>#berita" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Beranda
            </a>
        </div>
    </nav>

    <main class="news-wrap">
        <div class="news-article-card">
            <?php if (!$news): ?>
                <div class="text-center py-5">
                    <i class="far fa-newspaper mb-3" style="font-size: 3rem; color: #cbd5e1;"></i>
                    <h2 class="h4 fw-bold">Berita Tidak Ditemukan</h2>
                    <p class="text-muted">Artikel mungkin sudah dihapus atau belum dipublikasikan.</p>
                    <a href="<?= BASEURL ?>" class="btn-primary-asto mt-2">Ke Beranda</a>
                </div>
            <?php else: ?>
                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 mb-3">
                    <?= Security::e($news['category'] ?: 'Informasi') ?>
                </span>
                <h1 class="h2 fw-bold mb-3"><?= Security::e($news['title']) ?></h1>
                <p class="text-muted small mb-4">
                    <i class="far fa-clock me-1"></i>
                    <?= !empty($news['published_at']) ? date('d M Y, H:i', strtotime($news['published_at'])) . ' WIB' : '-' ?>
                </p>
                <?php if ($thumbUrl !== ''): ?>
                    <div class="position-relative mb-4">
                        <img src="<?= Security::e($thumbUrl) ?>"
                             alt="<?= Security::e($news['title']) ?>"
                             class="news-hero js-lightbox"
                             data-src="<?= Security::e($thumbUrl) ?>"
                             data-title="<?= Security::e($news['title']) ?>"
                             title="Klik untuk memperbesar gambar">
                    </div>
                <?php endif; ?>
                <?php if (!empty($news['summary'])): ?>
                    <p class="lead fw-medium text-dark border-start border-4 border-success ps-3 py-1 mb-4">
                        <?= Security::e($news['summary']) ?>
                    </p>
                <?php endif; ?>
                <div class="news-body"><?= nl2br(Security::e($news['content'] ?? '')) ?></div>
            <?php endif; ?>
        </div>
    </main>

    <?php require dirname(__DIR__) . '/templates/lightbox_modal.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= ASSETS ?>/js/app.js"></script>
</body>

</html>
