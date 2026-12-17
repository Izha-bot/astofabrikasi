<?php
class AuthController extends Controller
{
    public function index()
    {
        $this->login();
    }

    public function login()
    {
        if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) {
            $this->redirectAfterRole($_SESSION['role'] ?? 'user');
        }

        $data = $this->pullFlash();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateRequest()) {
                $data['message'] = 'Permintaan tidak valid (CSRF). Silakan muat ulang halaman.';
                $data['message_type'] = 'danger';
                $this->view('auth/login', $data);
                return;
            }

            $knrp = trim($_POST['knrp'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = trim($_POST['role'] ?? '');

            if ($knrp === '' || strlen($knrp) > 50 || $password === '' || strlen($password) > 255 || !in_array($role, Security::allowedRoles(), true)) {
                $data['message'] = 'Semua kolom wajib diisi dengan benar.';
                $data['message_type'] = 'danger';
            } else {
                $userModel = $this->model('UserModel');
                $user = $userModel->getUserByKnrpAndRole($knrp, $role);

                if ($user) {
                    if (($user['status'] ?? 'aktif') !== 'aktif') {
                        $data['message'] = 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.';
                        $data['message_type'] = 'warning';
                        $this->view('auth/login', $data);
                        return;
                    }

                    $storedPassword = $user['password'] ?? ($user['password_hash'] ?? '');
                    if (!empty($storedPassword) && password_verify($password, $storedPassword)) {
                        session_regenerate_id(true);
                        $_SESSION['is_logged_in'] = true;
                        $_SESSION['knrp'] = $user['knrp'];
                        $_SESSION['nama'] = $user['nama'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['user_id'] = (int) ($user['id'] ?? 0);
                        $_SESSION['last_activity'] = time();

                        AuditLog::log('LOGIN', 'users', (int) ($user['id'] ?? 0), null, ['role' => $user['role']], "Pengguna {$user['knrp']} berhasil masuk ke sistem.", $user['knrp']);

                        if ($user['role'] === 'welder') {
                            $welder = $this->model('WelderModel')->getWelderForUser($user['knrp'], $_SESSION['user_id']);
                            $_SESSION['welder_id'] = (int) ($welder['id'] ?? 0);
                        }

                        $this->setFlash('Selamat datang kembali, ' . $user['nama'] . '!', 'success');
                        $this->redirectAfterRole($user['role']);
                    }
                }

                $data['message'] = 'KNRP, kata sandi, atau peran tidak sesuai.';
                $data['message_type'] = 'danger';
            }
        }

        $this->view('auth/login', $data);
    }

    public function register()
    {
        if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) {
            $this->redirectAfterRole($_SESSION['role'] ?? 'user');
        }

        $data = ['message' => '', 'message_type' => '', 'old' => []];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateRequest()) {
                $data['message'] = 'Permintaan tidak valid (CSRF). Silakan muat ulang halaman.';
                $data['message_type'] = 'danger';
                $this->view('auth/register', $data);
                return;
            }

            $knrp = trim($_POST['knrp'] ?? '');
            $nama = trim($_POST['nama'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';
            $passwordConfirm = $_POST['password_confirm'] ?? null;

            $data['old'] = [
                'knrp'  => $knrp,
                'nama'  => $nama,
                'email' => $email,
                'phone' => $phone,
            ];

            if ($knrp === '' || strlen($knrp) > 50 || $nama === '' || strlen($nama) > 100 || strlen($password) < 8 || strlen($password) > 255) {
                $data['message'] = 'KNRP, nama lengkap, dan kata sandi (minimal 8 karakter) wajib diisi.';
                $data['message_type'] = 'danger';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $data['message'] = 'Format alamat email tidak valid.';
                $data['message_type'] = 'danger';
            } elseif ($passwordConfirm !== null && $password !== $passwordConfirm) {
                $data['message'] = 'Konfirmasi kata sandi tidak cocok.';
                $data['message_type'] = 'danger';
            } else {
                $userModel = $this->model('UserModel');
                if ($userModel->checkKnrpExists($knrp)) {
                    $data['message'] = 'Nomor KNRP sudah terdaftar di sistem.';
                    $data['message_type'] = 'danger';
                } else {
                    $registered = $userModel->registerUser([
                        'knrp'          => $knrp,
                        'nama'          => $nama,
                        'email'         => $email !== '' ? $email : null,
                        'phone'         => $phone !== '' ? $phone : null,
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'role'          => 'user',
                        'status'        => 'aktif',
                    ]);

                    if ($registered) {
                        $newId = $userModel->getLastInsertId();
                        AuditLog::log('CREATE', 'users', $newId, null, ['knrp' => $knrp, 'nama' => $nama, 'role' => 'user'], "Registrasi akun baru: $knrp", $knrp);
                        $this->setFlash('Registrasi berhasil! Silakan masuk menggunakan KNRP dan kata sandi Anda.', 'success');
                        $this->redirect('auth/login');
                    } else {
                        $data['message'] = 'Terjadi kesalahan saat menyimpan data registrasi.';
                        $data['message_type'] = 'danger';
                    }
                }
            }
        }

        $this->view('auth/register', $data);
    }

    public function logout()
    {
        if (isset($_SESSION['knrp'])) {
            AuditLog::log(
                'LOGOUT',
                'users',
                (int) ($_SESSION['user_id'] ?? 0),
                null,
                null,
                'Pengguna ' . $_SESSION['knrp'] . ' keluar dari sesi sistem.',
                $_SESSION['knrp']
            );
        }

        session_unset();
        session_destroy();

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $this->setFlash('Anda telah berhasil keluar dari sistem.', 'success');
        $this->redirect('auth/login');
    }
}
