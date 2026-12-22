<?php
class AdminController extends Controller
{
    public function __construct()
    {
        $this->requireRole('admin');
    }

    /* ─── Dashboard ─── */
    public function index()
    {
        $data = array_merge(['page_title' => 'Admin Dashboard'], $this->pullFlash());
        $requestModel = $this->model('RequestModel');
        $welderModel = $this->model('WelderModel');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateRequest()) {
                $this->setFlash('Permintaan tidak valid (CSRF). Silakan muat ulang halaman.', 'danger');
                $this->redirect('admin');
            }

            $action = $_POST['action'] ?? '';
            if ($action === 'delete_request') {
                $id = (int) ($_POST['id'] ?? 0);
                $snapshot = $id ? $requestModel->getById($id) : null;
                if ($id && $snapshot && $requestModel->adminDeleteRequest($id)) {
                    AuditLog::delete('fabrication_request', $id, [
                        'description' => $snapshot['description'] ?? '',
                        'status'      => $snapshot['status'] ?? '',
                        'created_at'  => $snapshot['created_at'] ?? null,
                        'lokasi'      => $snapshot['lokasi'] ?? '',
                    ]);
                    $this->setFlash('Laporan berhasil dihapus (' . Security::formatDateTime(Security::nowDateTime(), '-', true) . ').', 'success');
                }
            } elseif ($action === 'bulk_delete_requests') {
                $ids = $_POST['ids'] ?? [];
                if (!is_array($ids)) {
                    $ids = array_filter(array_map('trim', explode(',', (string) $ids)));
                }
                if (!empty($ids)) {
                    $cleanIds = array_values(array_filter(array_map('intval', $ids), static fn($v) => $v > 0));
                    $deleted = $requestModel->adminBulkDeleteRequests($cleanIds);
                    $tsStr = Security::formatDateTime(Security::nowDateTime(), '-', true);
                    AuditLog::log('DELETE', 'fabrication_request', 0, ['ids' => $cleanIds], ['deleted_at' => Security::nowDateTime()], "$deleted laporan dihapus secara massal pada $tsStr.");
                    $this->setFlash("$deleted data laporan kerusakan berhasil dihapus ($tsStr).", 'success');
                }
            }
            $this->redirect('admin');
        }

        $statusCounts = $requestModel->getStatusCounts();
        $data['requests'] = $requestModel->getAllRequests();
        $data['welders'] = $welderModel->getAllWelders();
        $data['status_counts'] = $statusCounts;
        $data['month_counts'] = $requestModel->getMonthlyCounts();
        $data['active_welders_count'] = count($welderModel->getActiveWelders(100));
        $data['total_requests'] = array_sum($statusCounts);

        $this->view('templates/header', $data);
        $this->view('templates/sidebar', $data);
        $this->view('admin/dashboard', $data);
        $this->view('templates/footer');
    }

    /* ─── Manage Welders ─── */
    public function manage_welders()
    {
        $data = array_merge(['page_title' => 'Kelola Welder'], $this->pullFlash());
        $welderModel = $this->model('WelderModel');
        $userModel = $this->model('UserModel');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateRequest()) {
                $this->setFlash('Permintaan tidak valid (CSRF). Silakan muat ulang halaman.', 'danger');
                $this->redirect('admin/manage_welders');
            }

            $action = $_POST['action'] ?? '';
            if ($action === 'add') {
                $nama = trim($_POST['nama'] ?? '');
                $userId = !empty($_POST['user_id']) ? (int) $_POST['user_id'] : null;
                if ($nama !== '') {
                    $uploadErr = null;
                    $foto = !empty($_FILES['foto']['name']) ? Security::storeImage($_FILES['foto'], 'assets/img/welders', $uploadErr) : null;
                    if (!empty($_FILES['foto']['name']) && $foto === null) {
                        $this->setFlash($uploadErr ?: 'Gagal mengunggah foto welder.', 'danger');
                        $this->redirect('admin/manage_welders');
                    }
                    $welderModel->addWelder([
                        'user_id'   => $userId,
                        'nama'      => $nama,
                        'is_active' => 1,
                        'foto'      => $foto,
                    ]);
                    AuditLog::create('welders', $welderModel->getLastInsertId(), ['nama' => $nama]);
                    $this->setFlash('Welder berhasil ditambahkan.', 'success');
                } else {
                    $this->setFlash('Nama welder tidak boleh kosong.', 'danger');
                }
            } elseif ($action === 'toggle') {
                $id = (int) ($_POST['id'] ?? 0);
                $welder = $welderModel->getWelderById($id);
                if ($welder) {
                    $newActive = $welder['is_active'] ? 0 : 1;
                    $welderModel->updateWelder([
                        'id'        => $id,
                        'nama'      => $welder['nama'],
                        'is_active' => $newActive,
                    ]);
                    AuditLog::update('welders', $id, ['is_active' => $welder['is_active']], ['is_active' => $newActive]);
                    $this->setFlash('Status welder berhasil diperbarui.', 'success');
                }
            } elseif ($action === 'edit') {
                $id = (int) ($_POST['id'] ?? 0);
                $nama = trim($_POST['nama'] ?? '');
                $userId = !empty($_POST['user_id']) ? (int) $_POST['user_id'] : null;
                if ($id && $nama !== '') {
                    $welder = $welderModel->getWelderById($id);
                    if ($welder) {
                        $removeFoto = !empty($_POST['remove_foto']);
                        $newFoto = null;
                        if (!empty($_FILES['foto']['name'])) {
                            $uploadErr = null;
                            $newFoto = Security::storeImage($_FILES['foto'], 'assets/img/welders', $uploadErr);
                            if ($newFoto === null) {
                                $this->setFlash($uploadErr ?: 'Gagal mengunggah foto welder.', 'danger');
                                $this->redirect('admin/manage_welders');
                            }
                        }
                        $welderModel->updateWelderFull($id, $nama, $welder['is_active'], $newFoto, $userId, $removeFoto);
                        AuditLog::update('welders', $id, $welder, ['nama' => $nama]);
                        $this->setFlash('Data welder berhasil diperbarui.', 'success');
                    }
                }
            } elseif ($action === 'delete') {
                $id = (int) ($_POST['id'] ?? 0);
                if ($id) {
                    if ($welderModel->countRequestsByWelder($id) > 0) {
                        $this->setFlash('Welder tidak dapat dihapus karena masih memiliki permohonan terkait.', 'warning');
                    } elseif ($welderModel->deleteWelder($id)) {
                        AuditLog::delete('welders', $id);
                        $this->setFlash('Welder berhasil dihapus.', 'success');
                    }
                }
            }
            $this->redirect('admin/manage_welders');
        }

        $data['welders'] = $welderModel->getAllWelders();
        $data['welder_users'] = $userModel->getUsersByRole('welder');

        $this->view('templates/header', $data);
        $this->view('templates/sidebar', $data);
        $this->view('admin/manage_welders', $data);
        $this->view('templates/footer');
    }

    /* ─── Manage Users ─── */
    public function manage_users()
    {
        $data = array_merge(['page_title' => 'Kelola Pengguna'], $this->pullFlash());
        $userModel = $this->model('UserModel');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateRequest()) {
                $this->setFlash('Permintaan tidak valid (CSRF). Silakan muat ulang halaman.', 'danger');
                $this->redirect('admin/manage_users');
            }

            $action = $_POST['action'] ?? '';
            if ($action === 'delete') {
                $knrp = trim($_POST['knrp'] ?? '');
                if ($knrp === ($_SESSION['knrp'] ?? '')) {
                    $this->setFlash('Tidak dapat menghapus akun yang sedang digunakan.', 'warning');
                } elseif ($knrp !== '') {
                    if ($userModel->countRequestsByUser($knrp) > 0) {
                        $this->setFlash('Pengguna tidak dapat dihapus karena masih memiliki permohonan aktif.', 'warning');
                    } elseif ($userModel->deleteUser($knrp)) {
                        AuditLog::delete('users', 0, ['knrp' => $knrp]);
                        $this->setFlash('Pengguna berhasil dihapus.', 'success');
                    }
                }
            } elseif ($action === 'edit_role') {
                $knrp = trim($_POST['knrp'] ?? '');
                $newRole = trim($_POST['role'] ?? '');
                if ($knrp === ($_SESSION['knrp'] ?? '')) {
                    $this->setFlash('Tidak dapat mengubah peran akun yang sedang digunakan.', 'warning');
                } elseif ($knrp !== '' && in_array($newRole, Security::allowedRoles(), true)) {
                    $userModel->updateRole($knrp, $newRole);
                    AuditLog::update('users', 0, ['knrp' => $knrp], ['role' => $newRole]);
                    $this->setFlash('Peran pengguna berhasil diperbarui.', 'success');
                }
            }
            $this->redirect('admin/manage_users');
        }

        $data['users'] = $userModel->getAllUsers();

        $this->view('templates/header', $data);
        $this->view('templates/sidebar', $data);
        $this->view('admin/manage_users', $data);
        $this->view('templates/footer');
    }

    /* ─── Report ─── */
    public function report()
    {
        $data = array_merge(['page_title' => 'Laporan & Ekspor'], $this->pullFlash());
        $requestModel = $this->model('RequestModel');
        $welderModel = $this->model('WelderModel');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateRequest()) {
                $this->setFlash('Permintaan tidak valid (CSRF). Silakan muat ulang halaman.', 'danger');
                $this->redirect('admin/report');
            }

            $action = $_POST['action'] ?? '';
            if ($action === 'update_status') {
                $id = (int) ($_POST['id'] ?? 0);
                $status = Security::normalizeStatus(trim($_POST['status'] ?? ''));
                $remark = isset($_POST['remark']) ? trim($_POST['remark']) : null;
                if ($id && $status) {
                    $current = $requestModel->getById($id);
                    $ok = $requestModel->updateStatus($id, $status, $_SESSION['knrp'], ($remark !== null && $remark !== '') ? $remark : null);
                    if ($ok && $current) {
                        Notif::notifyStatusTransition($current, $status, $_SESSION['knrp']);
                        AuditLog::statusChange('fabrication_request', $id, $current['status'], $status);
                        $this->setFlash('Status permohonan berhasil diperbarui (' . Security::formatDateTime(Security::nowDateTime(), '-', true) . ').', 'success');
                    } else {
                        error_log('AdminController update_status failed for id=' . $id . ' err=' . $requestModel->getLastError());
                        $this->setFlash('Gagal memperbarui status permohonan di database.', 'danger');
                    }
                }
            } elseif ($action === 'assign_welder') {
                $id = (int) ($_POST['id'] ?? 0);
                $welderId = (int) ($_POST['welder_id'] ?? 0);
                if ($id && $welderId) {
                    $current = $requestModel->getById($id);
                    $ok = $requestModel->assignWelder($id, $welderId);
                    if ($ok && $current) {
                        Notif::notifyStatusTransition($current, 'Ditugaskan', $_SESSION['knrp'], $welderId);
                        AuditLog::statusChange('fabrication_request', $id, $current['status'], 'Ditugaskan');
                        $this->setFlash('Welder berhasil ditugaskan (' . Security::formatDateTime(Security::nowDateTime(), '-', true) . ').', 'success');
                    } else {
                        error_log('AdminController assign_welder failed for id=' . $id . ' err=' . $requestModel->getLastError());
                        $this->setFlash('Gagal menugaskan welder di database.', 'danger');
                    }
                }
            } elseif ($action === 'delete_request') {
                $id = (int) ($_POST['id'] ?? 0);
                $snapshot = $id ? $requestModel->getById($id) : null;
                if ($id && $snapshot && $requestModel->adminDeleteRequest($id)) {
                    AuditLog::delete('fabrication_request', $id, [
                        'description' => $snapshot['description'] ?? '',
                        'status'      => $snapshot['status'] ?? '',
                        'created_at'  => $snapshot['created_at'] ?? null,
                        'lokasi'      => $snapshot['lokasi'] ?? '',
                    ]);
                    $this->setFlash('Permohonan berhasil dihapus (' . Security::formatDateTime(Security::nowDateTime(), '-', true) . ').', 'success');
                }
            } elseif ($action === 'bulk_delete_requests') {
                $ids = $_POST['ids'] ?? [];
                if (!is_array($ids)) {
                    $ids = array_filter(array_map('trim', explode(',', (string) $ids)));
                }
                if (!empty($ids)) {
                    $cleanIds = array_values(array_filter(array_map('intval', $ids), static fn($v) => $v > 0));
                    $deleted = $requestModel->adminBulkDeleteRequests($cleanIds);
                    $tsStr = Security::formatDateTime(Security::nowDateTime(), '-', true);
                    AuditLog::log('DELETE', 'fabrication_request', 0, ['ids' => $cleanIds], ['deleted_at' => Security::nowDateTime()], "$deleted laporan dihapus secara massal pada $tsStr.");
                    $this->setFlash("$deleted data laporan kerusakan berhasil dihapus ($tsStr).", 'success');
                }
            }
            $this->redirect('admin/report');
        }

        $data['requests'] = $requestModel->getAllRequests();
        $data['welders'] = $welderModel->getAllWelders();

        $this->view('templates/header', $data);
        $this->view('templates/sidebar', $data);
        $this->view('admin/report', $data);
        $this->view('templates/footer');
    }

    /* ─── Manage News ─── */
    public function manage_news()
    {
        $data = array_merge(['page_title' => 'Kelola Berita'], $this->pullFlash());
        $newsModel = $this->model('NewsModel');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateRequest()) {
                $this->setFlash('Permintaan tidak valid (CSRF). Silakan muat ulang halaman.', 'danger');
                $this->redirect('admin/manage_news');
            }

            $action = $_POST['action'] ?? '';
            if ($action === 'add' || $action === 'edit') {
                $id = (int) ($_POST['id'] ?? 0);
                $title = trim($_POST['title'] ?? '');
                $category = trim($_POST['category'] ?? '');
                $summary = trim($_POST['summary'] ?? '');
                $content = trim($_POST['content'] ?? '');
                $status = in_array(trim($_POST['status'] ?? 'Draft'), ['Draft', 'Published'], true)
                    ? trim($_POST['status']) : 'Draft';

                if ($title === '' || $category === '' || $content === '') {
                    $this->setFlash('Judul, kategori, dan konten berita wajib diisi.', 'danger');
                    $this->redirect('admin/manage_news');
                }

                $thumbnailPath = null;
                if (!empty($_FILES['thumbnail']['name'])) {
                    $uploadErr = null;
                    $thumbnailPath = Security::storeImage($_FILES['thumbnail'], 'uploads/news', $uploadErr);
                    if ($thumbnailPath === null) {
                        $this->setFlash($uploadErr ?: 'Gagal mengunggah thumbnail berita.', 'danger');
                        $this->redirect('admin/manage_news');
                    }
                }

                $payload = [
                    'title'            => $title,
                    'slug'             => Security::createSlug($title),
                    'thumbnail'        => $thumbnailPath,
                    'remove_thumbnail' => !empty($_POST['remove_thumbnail']),
                    'category'         => $category,
                    'summary'          => $summary,
                    'content'          => $content,
                    'status'           => $status,
                ];

                if ($action === 'add') {
                    if ($newsModel->addNews($payload)) {
                        AuditLog::create('news', $newsModel->getLastInsertId(), ['title' => $title, 'status' => $status]);
                        $this->setFlash('Berita berhasil ditambahkan.', 'success');
                    } else {
                        $this->setFlash('Gagal menambahkan berita.', 'danger');
                    }
                } elseif ($id > 0) {
                    if ($newsModel->updateNews($id, $payload)) {
                        AuditLog::update('news', $id, [], ['title' => $title, 'status' => $status]);
                        $this->setFlash('Berita berhasil diperbarui.', 'success');
                    } else {
                        $this->setFlash('Gagal memperbarui berita.', 'danger');
                    }
                }
            } elseif ($action === 'delete') {
                $id = (int) ($_POST['id'] ?? 0);
                if ($id && $newsModel->deleteNews($id)) {
                    AuditLog::delete('news', $id);
                    $this->setFlash('Berita berhasil dihapus.', 'success');
                }
            }
            $this->redirect('admin/manage_news');
        }

        $data['news_list'] = $newsModel->getAllNews();

        $this->view('templates/header', $data);
        $this->view('templates/sidebar', $data);
        $this->view('admin/manage_news', $data);
        $this->view('templates/footer');
    }
}
