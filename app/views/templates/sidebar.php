<?php
$currentTitle = $page_title ?? '';
$role = $_SESSION['role'] ?? 'user';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?= BASEURL ?>" class="brand">
            <div class="brand-logo-wrap">
                <img src="<?= ASSETS ?>/img/logo.png" alt="Logo KPP Mining">
            </div>
            <div>
                <div style="line-height:1.1;">ASTO<span>FABRIKASI</span></div>
                <small class="text-muted fw-semibold" style="font-size: 0.68rem;">KPP Mining Portal</small>
            </div>
        </a>
    </div>

    <ul class="sidebar-menu list-unstyled">
        <?php if ($role === 'admin'): ?>
            <li class="menu-label">Menu Utama</li>
            <li>
                <a href="<?= BASEURL ?>/admin"
                    class="nav-link <?= (strpos($currentTitle, 'Dashboard') !== false) ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
                </a>
            </li>
            <li class="menu-label">Manajemen</li>
            <li>
                <a href="<?= BASEURL ?>/admin/manage_users"
                    class="nav-link <?= (strpos($currentTitle, 'Pengguna') !== false) ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> <span>Kelola Pengguna</span>
                </a>
            </li>
            <li>
                <a href="<?= BASEURL ?>/admin/manage_welders"
                    class="nav-link <?= (strpos($currentTitle, 'Welder') !== false) ? 'active' : '' ?>">
                    <i class="fas fa-hard-hat"></i> <span>Kelola Welder</span>
                </a>
            </li>
            <li>
                <a href="<?= BASEURL ?>/admin/manage_news"
                    class="nav-link <?= (strpos($currentTitle, 'Berita') !== false) ? 'active' : '' ?>">
                    <i class="fas fa-newspaper"></i> <span>Kelola Berita</span>
                </a>
            </li>
            <li class="menu-label">Laporan Ekspor</li>
            <li>
                <a href="<?= BASEURL ?>/admin/report"
                    class="nav-link <?= (strpos($currentTitle, 'Laporan') !== false) ? 'active' : '' ?>">
                    <i class="fas fa-file-invoice"></i> <span>Data Laporan</span>
                </a>
            </li>
        <?php elseif ($role === 'welder'): ?>
            <li class="menu-label">Navigasi Welder</li>
            <li>
                <a href="<?= BASEURL ?>/welder"
                    class="nav-link <?= (strpos($currentTitle, 'Dashboard Welder') !== false) ? 'active' : '' ?>">
                    <i class="fas fa-hard-hat"></i> <span>Tugas Saya</span>
                </a>
            </li>
        <?php else: ?>
            <li class="menu-label">Navigasi Saya</li>
            <li>
                <a href="<?= BASEURL ?>/dashboard"
                    class="nav-link <?= (strpos($currentTitle, 'Dashboard') !== false) ? 'active' : '' ?>">
                    <i class="fas fa-clipboard-list"></i> <span>Permohonan Saya</span>
                </a>
            </li>
            <li>
                <a href="<?= BASEURL ?>/dashboard/form"
                    class="nav-link <?= (strpos($currentTitle, 'Formulir') !== false) ? 'active' : '' ?>">
                    <i class="fas fa-plus-circle"></i> <span>Buat Permintaan</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <div class="sidebar-footer">
        <a href="<?= BASEURL ?>" class="btn-home-link">
            <i class="fas fa-globe"></i> Lihat Beranda
        </a>
        <a href="<?= BASEURL ?>/auth/logout" class="btn-logout">
            <i class="fas fa-sign-out-alt"></i> Keluar Sistem
        </a>
    </div>
</aside>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="main-content" id="mainContent">
    <nav class="topbar">
        <div class="topbar-left">
            <button class="btn-toggle-sidebar" id="sidebarToggle" type="button" aria-label="Toggle sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <div>
                <h4 class="page-title"><?= Security::e($currentTitle ?: 'Dashboard') ?></h4>
                <span class="text-muted d-none d-sm-inline-block" style="font-size: 0.76rem;">Portal Fabrikasi &bull; KPP Mining (Asto)</span>
            </div>
        </div>

        <div class="topbar-right">
            <?php
            $notifCount = 0;
            $unreadNotifs = [];
            if (isset($_SESSION['knrp'])) {
                try {
                    $notifCount = Notif::countUnread($_SESSION['knrp']);
                    $unreadNotifs = Notif::getUnread($_SESSION['knrp'], 8);
                } catch (Throwable $e) {
                    $notifCount = 0;
                    $unreadNotifs = [];
                }
            }
            ?>
            <div class="dropdown position-relative">
                <button class="btn btn-sm btn-outline-secondary position-relative" id="notifToggle" title="Notifikasi"
                    data-bs-toggle="dropdown" aria-expanded="false" data-baseurl="<?= BASEURL ?>"
                    style="border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border: 1px solid var(--ind-border); color: var(--ind-text);">
                    <i class="fas fa-bell"></i>
                    <?php if ($notifCount > 0): ?>
                        <span id="notifBadgeCount" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                            style="font-size: 0.62rem;">
                            <?= $notifCount > 99 ? '99+' : $notifCount ?>
                        </span>
                    <?php endif; ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow p-0 border" style="width: 340px; max-width: 92vw; border-radius: 14px; overflow: hidden;">
                    <div class="d-flex align-items-center justify-content-between px-3 py-2 bg-light border-bottom">
                        <span class="fw-bold small">Notifikasi</span>
                        <span id="notifHeaderActions">
                        <?php if ($notifCount > 0): ?>
                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-success fw-semibold"
                                id="markAllNotifBtn" data-baseurl="<?= BASEURL ?>" style="font-size: 0.78rem;">
                                Tandai semua dibaca
                            </button>
                        <?php endif; ?>
                        </span>
                    </div>
                    <ul class="list-unstyled mb-0" id="notifDropdownList" style="max-height: 300px; overflow-y: auto;">
                        <?php if ($unreadNotifs): ?>
                            <?php foreach ($unreadNotifs as $notif): ?>
                                <li class="border-bottom">
                                    <div class="px-3 py-2">
                                        <strong class="d-block small text-dark"><?= Security::e($notif['title'] ?? 'Pembaruan') ?></strong>
                                        <span class="small text-muted d-block"><?= Security::e($notif['message'] ?? '') ?></span>
                                        <small class="text-secondary" style="font-size: 0.7rem; font-variant-numeric: tabular-nums;">
                                            <i class="far fa-clock me-1"></i><?= !empty($notif['created_at']) ? Security::formatDateTime($notif['created_at'], '', true) : '' ?>
                                        </small>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li><span class="dropdown-item-text text-muted small py-3 d-block text-center">Tidak ada notifikasi baru.</span></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <div class="user-profile">
                <div class="avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-info d-none d-md-flex">
                    <span class="user-name"><?= Security::e($_SESSION['nama'] ?? 'Pengguna') ?></span>
                    <span class="user-role"><?= Security::e($role) ?></span>
                </div>
            </div>
        </div>
    </nav>

    <main class="content-area">
