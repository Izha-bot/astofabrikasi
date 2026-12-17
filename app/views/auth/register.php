<?php
$old = $old ?? [];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — ASTOFABRIKASI Portal</title>
    <meta name="description" content="Daftarkan akun baru untuk mengakses portal manajemen fabrikasi ASTOFABRIKASI.">
    <link rel="icon" type="image/png" href="<?= ASSETS ?>/img/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= ASSETS ?>/css/public.css">
</head>

<body class="auth-split">

    <!-- Left Panel -->
    <div class="auth-left">
        <div>
            <a href="<?= BASEURL ?>" class="auth-logo-pill mb-5">
                <img src="<?= ASSETS ?>/img/logo.png" alt="Logo KPP Mining">
                <span class="brand-divider"></span>
                <span class="brand-text" style="font-size: 1.05rem;">ASTO<span>FABRIKASI</span></span>
            </a>

            <h2 class="fw-bold display-6 mb-3">Bergabung dengan<br>Portal Fabrikasi</h2>
            <p class="text-white-50 mb-4" style="max-width: 400px;">
                Daftarkan akun Anda untuk mengajukan permohonan fabrikasi, melacak progres welder, dan memberi penilaian kinerja.
            </p>

            <ol class="list-unstyled d-flex flex-column gap-3 mt-4">
                <li class="d-flex align-items-center gap-3">
                    <span class="badge rounded-circle bg-white text-success d-flex align-items-center justify-content-center" style="width:28px;height:28px;">1</span>
                    <span>Isi formulir pendaftaran dengan KNRP valid</span>
                </li>
                <li class="d-flex align-items-center gap-3">
                    <span class="badge rounded-circle bg-white text-success d-flex align-items-center justify-content-center" style="width:28px;height:28px;">2</span>
                    <span>Masuk menggunakan KNRP dan kata sandi</span>
                </li>
                <li class="d-flex align-items-center gap-3">
                    <span class="badge rounded-circle bg-white text-success d-flex align-items-center justify-content-center" style="width:28px;height:28px;">3</span>
                    <span>Ajukan permohonan &amp; pantau progres real-time</span>
                </li>
            </ol>
        </div>

        <div class="small text-white-50">
            &copy; <?= date('Y') ?> ASTOFABRIKASI &bull; KPP Mining (member of ASTRA).
        </div>
    </div>

    <!-- Right Panel -->
    <div class="auth-right">
        <div class="auth-card" style="max-width: 460px;">
            <a href="<?= BASEURL ?>" class="small text-muted text-decoration-none d-inline-flex align-items-center gap-1 mb-3 fw-semibold">
                <i class="fas fa-arrow-left"></i> Kembali ke Beranda
            </a>

            <h1 class="h4 fw-bold mb-1">Buat Akun Baru</h1>
            <p class="text-muted small mb-4">Lengkapi data berikut untuk mendaftar sebagai pemohon.</p>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= Security::e($message_type ?: 'danger') ?> d-flex align-items-center gap-2 rounded-3 small">
                    <i class="fas <?= ($message_type ?? '') === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                    <span><?= Security::e($message) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= BASEURL ?>/auth/register" method="POST" id="registerForm" data-validate="true" novalidate>
                <?= Security::field() ?>

                <div class="mb-3">
                    <label for="knrp" class="form-label fw-semibold small">Nomor KNRP <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-modern" id="knrp" name="knrp"
                        value="<?= Security::e($old['knrp'] ?? '') ?>" placeholder="Contoh: KT25001" required maxlength="50" autocomplete="username">
                </div>

                <div class="mb-3">
                    <label for="nama" class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-modern" id="nama" name="nama"
                        value="<?= Security::e($old['nama'] ?? '') ?>" placeholder="Masukkan nama lengkap" required maxlength="100" autocomplete="name">
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label for="email" class="form-label fw-semibold small">Email (Opsional)</label>
                        <input type="email" class="form-control form-control-modern" id="email" name="email"
                            value="<?= Security::e($old['email'] ?? '') ?>" placeholder="nama@kppmining.com" maxlength="100">
                    </div>
                    <div class="col-sm-6">
                        <label for="phone" class="form-label fw-semibold small">No. HP (Opsional)</label>
                        <input type="text" class="form-control form-control-modern" id="phone" name="phone"
                            value="<?= Security::e($old['phone'] ?? '') ?>" placeholder="08xxxxxxxxxx" maxlength="20">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold small">Kata Sandi (Min. 8 karakter) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <input type="password" class="form-control form-control-modern border-end-0" id="password" name="password"
                            placeholder="Minimal 8 karakter" required minlength="8" autocomplete="new-password">
                        <button type="button" class="input-group-text bg-light" id="togglePw" aria-label="Tampilkan kata sandi">
                            <i class="fas fa-eye text-muted" id="togglePwIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password_confirm" class="form-label fw-semibold small">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                    <input type="password" class="form-control form-control-modern" id="password_confirm" name="password_confirm"
                        placeholder="Ulangi kata sandi" required minlength="8" autocomplete="new-password">
                </div>

                <button type="submit" class="btn-primary-asto w-100 py-2.5" id="submitBtn" data-loading-text="Mendaftarkan...">
                    <i class="fas fa-user-plus"></i> Daftarkan Akun
                </button>
            </form>

            <div class="text-center mt-4 small text-muted">
                Sudah punya akun? <a href="<?= BASEURL ?>/auth/login" class="text-success fw-semibold text-decoration-none">Masuk di sini</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= ASSETS ?>/js/app.js"></script>
    <script>
        document.getElementById('togglePw')?.addEventListener('click', function () {
            const pw = document.getElementById('password');
            const icon = document.getElementById('togglePwIcon');
            const isPw = pw.type === 'password';
            pw.type = isPw ? 'text' : 'password';
            icon.className = isPw ? 'fas fa-eye-slash text-muted' : 'fas fa-eye text-muted';
        });

        document.getElementById('registerForm')?.addEventListener('submit', function (e) {
            const pw = document.getElementById('password').value;
            const pwc = document.getElementById('password_confirm').value;
            if (pw !== pwc) {
                e.preventDefault();
                e.stopPropagation();
                AstoUI.toast('error', 'Konfirmasi kata sandi tidak cocok.');
            }
        });
    </script>
</body>

</html>
