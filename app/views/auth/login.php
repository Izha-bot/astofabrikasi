<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Portal — ASTOFABRIKASI</title>
    <link rel="icon" type="image/png" href="<?= ASSETS ?>/img/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= ASSETS ?>/css/public.css">
</head>

<body class="auth-page">

    <div class="auth-card">
        <div class="text-center mb-4">
            <a href="<?= BASEURL ?>" class="auth-logo-pill mb-3">
                <img src="<?= ASSETS ?>/img/logo.png" alt="Logo KPP Mining">
                <span class="brand-divider"></span>
                <span class="brand-text" style="font-size: 1.05rem;">ASTO<span>FABRIKASI</span></span>
            </a>
            <h1 class="h4 fw-bold mt-2 mb-1">Selamat Datang</h1>
            <p class="text-muted small mb-0">Masuk ke portal manajemen fabrikasi KPP Mining</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= Security::e($message_type ?: 'danger') ?> d-flex align-items-center gap-2 rounded-3 small">
                <i class="fas <?= ($message_type ?? '') === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                <span><?= Security::e($message) ?></span>
            </div>
        <?php endif; ?>

        <form action="<?= BASEURL ?>/auth/login" method="POST" id="loginForm" data-validate="true" novalidate>
            <?= Security::field() ?>

            <div class="mb-3">
                <label for="knrp" class="form-label fw-semibold small">Nomor KNRP</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-id-badge text-muted"></i></span>
                    <input type="text" id="knrp" name="knrp" class="form-control form-control-modern border-start-0 ps-0"
                        placeholder="Masukkan Nomor KNRP" required maxlength="50" autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small">Kata Sandi</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" id="password" name="password"
                        class="form-control form-control-modern border-start-0 border-end-0 ps-0"
                        placeholder="Masukkan kata sandi" required>
                    <button type="button" class="input-group-text bg-light" id="togglePw" aria-label="Tampilkan kata sandi">
                        <i class="fas fa-eye text-muted" id="toggleIcon"></i>
                    </button>
                </div>
            </div>

            <div class="mb-4">
                <label for="role" class="form-label fw-semibold small">Masuk Sebagai</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-user-shield text-muted"></i></span>
                    <select id="role" name="role" class="form-select form-select-modern border-start-0 ps-0" required>
                        <option value="user">Pengguna / Pemohon</option>
                        <option value="welder">Welder</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn-primary-asto w-100 py-2.5" id="submitBtn" data-loading-text="Memverifikasi...">
                <i class="fas fa-sign-in-alt"></i> Masuk Sekarang
            </button>
        </form>

        <div class="text-center mt-4 small text-muted">
            Belum punya akun? <a href="<?= BASEURL ?>/auth/register" class="text-success fw-semibold text-decoration-none">Daftar di sini</a>
        </div>
        <div class="text-center mt-2">
            <a href="<?= BASEURL ?>" class="small text-muted text-decoration-none">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Beranda
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= ASSETS ?>/js/app.js"></script>
    <script>
        document.getElementById('togglePw')?.addEventListener('click', function () {
            const pw = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            const isPw = pw.type === 'password';
            pw.type = isPw ? 'text' : 'password';
            icon.className = isPw ? 'fas fa-eye-slash text-muted' : 'fas fa-eye text-muted';
        });
    </script>
</body>

</html>
