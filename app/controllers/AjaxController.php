<?php
class AjaxController extends Controller
{
    public function __construct()
    {
        if (ob_get_level() === 0) {
            ob_start();
        }
        @ini_set('display_errors', '0');
        header('Content-Type: application/json; charset=utf-8');
        if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Sesi tidak valid. Silakan masuk kembali.'], 401);
        }
        if (!Security::validateRequest()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman.'], 403);
        }
    }

    private function requireAdmin()
    {
        if (($_SESSION['role'] ?? '') !== 'admin') {
            $this->jsonResponse(['status' => 'error', 'message' => 'Akses ditolak. Khusus administrator.'], 403);
        }
    }

    private function handleFileUpload($file, $uploadDir = 'uploads', ?string &$error = null): ?string
    {
        return Security::storeImage($file, $uploadDir, $error);
    }

    private function pickUploadedFile(array $fieldNames): ?array
    {
        foreach ($fieldNames as $name) {
            if (!empty($_FILES[$name]['name'])) {
                return $_FILES[$name];
            }
        }
        return null;
    }

    public function notifications()
    {
        $knrp = $_SESSION['knrp'] ?? '';
        $action = $_POST['action'] ?? '';

        if ($action === 'mark_read') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                Notif::markRead($id, $knrp);
            }
            $this->jsonResponse(['status' => 'success', 'unread' => Notif::countUnread($knrp)]);
        } elseif ($action === 'mark_all_read') {
            Notif::markAllRead($knrp);
            $this->jsonResponse(['status' => 'success', 'unread' => 0]);
        } elseif ($action === 'list') {
            $rows = array_map(static function ($n) {
                $n['created_at_fmt'] = Security::formatDateTime($n['created_at'] ?? null);
                return $n;
            }, Notif::getAll($knrp, 20));
            $this->jsonResponse([
                'status' => 'success',
                'unread' => Notif::countUnread($knrp),
                'data'   => $rows,
            ]);
        }

        $this->jsonResponse(['status' => 'error', 'message' => 'Aksi notifikasi tidak dikenal.'], 400);
    }

    public function manage_welders()
    {
        $this->requireAdmin();
        $welderModel = $this->model('WelderModel');
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $nama = trim($_POST['nama'] ?? '');
            $userId = !empty($_POST['user_id']) ? (int) $_POST['user_id'] : null;
            $isActive = isset($_POST['is_active']) ? ((int) $_POST['is_active'] ? 1 : 0) : 1;

            if ($nama === '') {
                $this->jsonResponse(['status' => 'error', 'message' => 'Nama welder tidak boleh kosong.'], 422);
            }

            $foto = null;
            if (!empty($_FILES['foto']['name'])) {
                $err = null;
                $foto = $this->handleFileUpload($_FILES['foto'], 'assets/img/welders', $err);
                if ($foto === null) {
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah foto welder.'], 422);
                }
            }

            $welderModel->addWelder([
                'user_id'   => $userId,
                'nama'      => $nama,
                'is_active' => $isActive,
                'foto'      => $foto,
            ]);
            AuditLog::create('welders', $welderModel->getLastInsertId(), ['nama' => $nama, 'is_active' => $isActive]);
            $this->jsonResponse(['status' => 'success', 'message' => 'Welder berhasil ditambahkan.']);
        } elseif ($action === 'edit') {
            $id = (int) ($_POST['id'] ?? 0);
            $nama = trim($_POST['nama'] ?? '');
            $userId = !empty($_POST['user_id']) ? (int) $_POST['user_id'] : null;
            $welder = $welderModel->getWelderById($id);
            if (!$welder || $nama === '') {
                $this->jsonResponse(['status' => 'error', 'message' => 'Data welder tidak valid.'], 422);
            }

            $isActive = isset($_POST['is_active']) ? ((int) $_POST['is_active'] ? 1 : 0) : (int) $welder['is_active'];
            $removeFoto = !empty($_POST['remove_foto']);
            $newFoto = null;
            if (!empty($_FILES['foto']['name'])) {
                $err = null;
                $newFoto = $this->handleFileUpload($_FILES['foto'], 'assets/img/welders', $err);
                if ($newFoto === null) {
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah foto welder.'], 422);
                }
            }

            $welderModel->updateWelderFull($id, $nama, $isActive, $newFoto, $userId, $removeFoto);
            AuditLog::update('welders', $id, $welder, ['nama' => $nama, 'is_active' => $isActive]);
            $this->jsonResponse(['status' => 'success', 'message' => 'Data welder berhasil diperbarui.']);
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($welderModel->countRequestsByWelder($id) > 0) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Welder tidak dapat dihapus karena masih memiliki permohonan terkait.'], 409);
            }
            if ($welderModel->deleteWelder($id)) {
                AuditLog::delete('welders', $id);
                $this->jsonResponse(['status' => 'success', 'message' => 'Welder berhasil dihapus.']);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Welder tidak ditemukan.'], 404);
        } elseif ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            $welder = $welderModel->getWelderById($id);
            if (!$welder) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Welder tidak ditemukan.'], 404);
            }
            $newActive = $welder['is_active'] ? 0 : 1;
            $welderModel->updateWelder([
                'id'        => $id,
                'nama'      => $welder['nama'],
                'is_active' => $newActive,
            ]);
            AuditLog::update('welders', $id, ['is_active' => $welder['is_active']], ['is_active' => $newActive]);
            $this->jsonResponse(['status' => 'success', 'message' => 'Status welder berhasil diperbarui.']);
        } elseif ($action === 'get_all') {
            $this->jsonResponse(['status' => 'success', 'data' => $welderModel->getAllWelders()]);
        }

        $this->jsonResponse(['status' => 'error', 'message' => 'Aksi tidak valid.'], 400);
    }

    public function manage_users()
    {
        $this->requireAdmin();
        $userModel = $this->model('UserModel');
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $knrp = trim($_POST['knrp'] ?? '');
            $nama = trim($_POST['nama'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = trim($_POST['role'] ?? 'user');
            $status = in_array(trim($_POST['status'] ?? 'aktif'), ['aktif', 'non-aktif'], true) ? trim($_POST['status']) : 'aktif';

            if ($knrp === '' || strlen($knrp) > 50 || $nama === '' || strlen($password) < 8) {
                $this->jsonResponse(['status' => 'error', 'message' => 'KNRP, nama lengkap, dan kata sandi (min. 8 karakter) wajib diisi.'], 422);
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Format email tidak valid.'], 422);
            }
            if (!in_array($role, Security::allowedRoles(), true)) {
                $role = 'user';
            }
            if ($userModel->checkKnrpExists($knrp)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Nomor KNRP sudah terdaftar.'], 409);
            }

            $userModel->register($knrp, $nama, $password, $role, $email ?: null, $phone ?: null, $status);
            AuditLog::create('users', $userModel->getLastInsertId(), ['knrp' => $knrp, 'nama' => $nama, 'role' => $role, 'status' => $status]);
            $this->jsonResponse(['status' => 'success', 'message' => 'Pengguna baru berhasil ditambahkan.']);
        } elseif ($action === 'edit') {
            $knrp = trim($_POST['knrp'] ?? '');
            $existing = $userModel->getUserByKnrp($knrp);
            if (!$existing) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Pengguna tidak ditemukan.'], 404);
            }

            $nama = trim($_POST['nama'] ?? $existing['nama']);
            $email = trim($_POST['email'] ?? ($existing['email'] ?? ''));
            $phone = trim($_POST['phone'] ?? ($existing['phone'] ?? ''));
            $role = trim($_POST['role'] ?? $existing['role']);
            $status = in_array(trim($_POST['status'] ?? $existing['status']), ['aktif', 'non-aktif'], true) ? trim($_POST['status'] ?? $existing['status']) : $existing['status'];
            $newPassword = $_POST['password'] ?? '';

            if ($nama === '' || !in_array($role, Security::allowedRoles(), true)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Data pengguna tidak valid.'], 422);
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Format email tidak valid.'], 422);
            }
            if ($newPassword !== '' && strlen($newPassword) < 8) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Kata sandi baru minimal 8 karakter.'], 422);
            }
            if ($knrp === ($_SESSION['knrp'] ?? '') && ($role !== $_SESSION['role'] || $status !== 'aktif')) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Tidak dapat mengubah peran atau menonaktifkan akun yang sedang dipakai.'], 403);
            }

            $userModel->updateUser($knrp, $nama, $role, $email ?: null, $phone ?: null, $status, $newPassword !== '' ? $newPassword : null);
            AuditLog::update('users', (int) ($existing['id'] ?? 0), $existing, ['nama' => $nama, 'role' => $role, 'status' => $status]);
            $this->jsonResponse(['status' => 'success', 'message' => 'Data pengguna berhasil diperbarui.']);
        } elseif ($action === 'toggle_status') {
            $knrp = trim($_POST['knrp'] ?? '');
            $existing = $userModel->getUserByKnrp($knrp);
            if (!$existing) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Pengguna tidak ditemukan.'], 404);
            }
            if ($knrp === ($_SESSION['knrp'] ?? '')) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Tidak dapat menonaktifkan akun yang sedang digunakan.'], 403);
            }
            $newStatus = ($existing['status'] ?? 'aktif') === 'aktif' ? 'non-aktif' : 'aktif';
            $userModel->toggleStatus($knrp, $newStatus);
            AuditLog::update('users', (int) ($existing['id'] ?? 0), ['status' => $existing['status']], ['status' => $newStatus]);
            $this->jsonResponse(['status' => 'success', 'message' => "Status akun $knrp diubah menjadi $newStatus."]);
        } elseif ($action === 'delete') {
            $knrp = trim($_POST['knrp'] ?? '');
            if ($knrp === '') {
                $this->jsonResponse(['status' => 'error', 'message' => 'KNRP tidak valid.'], 422);
            }
            if ($knrp === ($_SESSION['knrp'] ?? '')) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Tidak dapat menghapus akun yang sedang digunakan.'], 403);
            }
            $existing = $userModel->getUserByKnrp($knrp);
            if ($existing && ($existing['role'] ?? '') === 'admin') {
                $this->jsonResponse(['status' => 'error', 'message' => 'Akun administrator dilindungi dan tidak dapat dihapus.'], 403);
            }
            if ($userModel->countRequestsByUser($knrp) > 0) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Tidak dapat dihapus karena masih memiliki permohonan terkait.'], 409);
            }
            if ($userModel->deleteUser($knrp)) {
                AuditLog::delete('users', (int) ($existing['id'] ?? 0), ['knrp' => $knrp]);
                $this->jsonResponse(['status' => 'success', 'message' => 'Pengguna berhasil dihapus.']);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Gagal menghapus pengguna.'], 500);
        } elseif ($action === 'get_all') {
            $this->jsonResponse(['status' => 'success', 'data' => $userModel->getAllUsers()]);
        }

        $this->jsonResponse(['status' => 'error', 'message' => 'Aksi tidak valid.'], 400);
    }

    public function manage_requests()
    {
        $this->requireAdmin();
        $requestModel = $this->model('RequestModel');
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $month = Security::normalizeMonthLabel($_POST['month'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $keperluan = trim($_POST['keperluan'] ?? '');
            $lokasi = trim($_POST['lokasi'] ?? '');
            $qty = max(1, (int) ($_POST['qty'] ?? 1));
            $welderId = (int) ($_POST['welder_id'] ?? 0);
            $status = Security::normalizeStatus(trim($_POST['status'] ?? 'Diajukan')) ?? 'Diajukan';
            $remark = trim($_POST['remark'] ?? '');

            if ($description === '' || $keperluan === '' || $lokasi === '') {
                $this->jsonResponse(['status' => 'error', 'message' => 'Deskripsi, keperluan, dan lokasi wajib diisi.'], 422);
            }

            if ($welderId > 0 && $status === 'Diajukan') {
                $status = 'Ditugaskan';
            }

            $foto = null;
            $requestFile = $this->pickUploadedFile(['foto', 'photo']);
            if ($requestFile !== null) {
                $err = null;
                $foto = $this->handleFileUpload($requestFile, 'uploads/requests', $err);
                if ($foto === null) {
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah foto request.'], 422);
                }
            }

            $resultFoto = null;
            $resultFile = $this->pickUploadedFile(['result_photo', 'foto_hasil']);
            if ($resultFile !== null) {
                $err = null;
                $resultFoto = $this->handleFileUpload($resultFile, 'uploads/results', $err);
                if ($resultFoto === null) {
                    if ($foto !== null) {
                        Security::deleteFile($foto);
                    }
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah foto hasil pengerjaan.'], 422);
                }
            }

            $ok = $requestModel->addRequest([
                'month'           => $month,
                'description'     => $description,
                'qty'             => $qty,
                'keperluan'       => $keperluan,
                'lokasi'          => $lokasi,
                'request_by_knrp' => $_SESSION['knrp'],
                'actor_knrp'      => $_SESSION['knrp'],
                'status'          => $status,
                'welder_id'       => $welderId,
                'remark'          => $remark,
                'photo'           => $foto,
                'result_photo'    => $resultFoto,
            ]);

            if ($ok) {
                $newId = $requestModel->getLastInsertId();
                $created = $requestModel->getById($newId);
                $enriched = $created ? RequestModel::enrichRow($created) : null;
                AuditLog::create('fabrication_request', $newId, [
                    'description'  => $description,
                    'status'       => $status,
                    'created_at'   => $created['created_at'] ?? Security::nowDateTime(),
                    'photo'        => $foto,
                    'result_photo' => $resultFoto,
                ]);
                if ($welderId > 0 && $created) {
                    Notif::notifyStatusTransition($created, $status, $_SESSION['knrp'], $welderId);
                }
                $this->jsonResponse([
                    'status'      => 'success',
                    'message'     => 'Laporan fabrikasi berhasil ditambahkan (' . Security::formatDateTime($created['created_at'] ?? Security::nowDateTime(), '-', true) . ').',
                    'data'        => $enriched,
                    'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
                ]);
            }
            if ($foto !== null) {
                Security::deleteFile($foto);
            }
            if ($resultFoto !== null) {
                Security::deleteFile($resultFoto);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Gagal menyimpan laporan.'], 500);
        } elseif ($action === 'edit' || $action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $request = $requestModel->getById($id);
            if (!$request) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Laporan tidak ditemukan.'], 404);
            }

            $month = Security::normalizeMonthLabel($_POST['month'] ?? $request['month']);
            $description = trim($_POST['description'] ?? $request['description']);
            $keperluan = trim($_POST['keperluan'] ?? $request['keperluan']);
            $lokasi = trim($_POST['lokasi'] ?? $request['lokasi']);
            $qty = max(1, (int) ($_POST['qty'] ?? $request['qty']));
            $status = Security::normalizeStatus(trim($_POST['status'] ?? $request['status'])) ?? $request['status'];
            $welderId = (int) ($_POST['welder_id'] ?? ($request['welder_id'] ?? 0));
            $remark = isset($_POST['remark']) ? trim($_POST['remark']) : $request['remark'];

            if ($description === '' || $keperluan === '' || $lokasi === '') {
                $this->jsonResponse(['status' => 'error', 'message' => 'Deskripsi, keperluan, dan lokasi wajib diisi.'], 422);
            }

            $newFoto = null;
            $requestFile = $this->pickUploadedFile(['foto', 'photo']);
            if ($requestFile !== null) {
                $err = null;
                $newFoto = $this->handleFileUpload($requestFile, 'uploads/requests', $err);
                if ($newFoto === null) {
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah foto request baru.'], 422);
                }
            }

            $newResultFoto = null;
            $resultFile = $this->pickUploadedFile(['result_photo', 'foto_hasil']);
            if ($resultFile !== null) {
                $err = null;
                $newResultFoto = $this->handleFileUpload($resultFile, 'uploads/results', $err);
                if ($newResultFoto === null) {
                    if ($newFoto !== null) {
                        Security::deleteFile($newFoto);
                    }
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah foto hasil pengerjaan baru.'], 422);
                }
            }

            $removePhoto = !empty($_POST['remove_photo']);
            $removeResultPhoto = !empty($_POST['remove_result_photo']);

            $ok = $requestModel->adminUpdate($id, [
                'month'       => $month,
                'description' => $description,
                'qty'         => $qty,
                'keperluan'   => $keperluan,
                'lokasi'      => $lokasi,
                'status'      => $status,
                'welder_id'   => $welderId,
                'remark'      => $remark,
            ], null, $_SESSION['knrp'], [
                'photo'               => $newFoto,
                'remove_photo'        => $removePhoto,
                'result_photo'        => $newResultFoto,
                'remove_result_photo' => $removeResultPhoto,
            ]);

            if ($ok) {
                $updated = $requestModel->getById($id);
                if ($status !== $request['status']) {
                    Notif::notifyStatusTransition($request, $status, $_SESSION['knrp'], $welderId);
                    AuditLog::statusChange('fabrication_request', $id, $request['status'], $status);
                } elseif ($welderId > 0 && (int) ($request['welder_id'] ?? 0) !== $welderId) {
                    Notif::notifyWelder($welderId, 'Penugasan Laporan Baru', 'Anda ditugaskan pada laporan REP-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT) . ' (' . Security::formatDateTime(Security::nowDateTime(), '-', true) . ').', 'info', '/welder');
                }
                AuditLog::update('fabrication_request', $id, $request, [
                    'description'  => $description,
                    'status'       => $status,
                    'welder_id'    => $welderId,
                    'updated_at'   => $updated['updated_at'] ?? Security::nowDateTime(),
                    'photo'        => $newFoto ?? ($removePhoto ? null : $request['photo']),
                    'result_photo' => $newResultFoto ?? ($removeResultPhoto ? null : ($request['result_photo'] ?? null)),
                ]);
                $this->jsonResponse([
                    'status'      => 'success',
                    'message'     => 'Laporan berhasil diperbarui (' . Security::formatDateTime($updated['updated_at'] ?? Security::nowDateTime(), '-', true) . ').',
                    'data'        => $updated ? RequestModel::enrichRow($updated) : null,
                    'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
                ]);
            }
            if ($newFoto !== null) {
                Security::deleteFile($newFoto);
            }
            if ($newResultFoto !== null) {
                Security::deleteFile($newResultFoto);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Gagal memperbarui laporan.'], 500);
        } elseif ($action === 'update_status') {
            $id = (int) ($_POST['id'] ?? 0);
            $status = Security::normalizeStatus(trim($_POST['status'] ?? ''));
            $remark = isset($_POST['remark']) ? trim($_POST['remark']) : null;
            $current = $requestModel->getById($id);
            if (!$current || !$status) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Data atau status tidak valid.'], 422);
            }

            $ok = $requestModel->updateStatus($id, $status, $_SESSION['knrp'] ?? null, ($remark !== null && $remark !== '') ? $remark : null);
            if (!$ok) {
                error_log('Ajax update_status failed for id=' . $id . ' status=' . $status . ' err=' . $requestModel->getLastError());
                $this->jsonResponse(['status' => 'error', 'message' => 'Gagal menyimpan perubahan status ke database. Periksa log server atau skema tabel.'], 500);
            }

            $updated = $requestModel->getById($id);
            if (!$updated || ($updated['status'] ?? '') !== $status) {
                error_log('Ajax update_status verification mismatch for id=' . $id . ' expected=' . $status . ' got=' . ($updated['status'] ?? 'NULL'));
                $this->jsonResponse(['status' => 'error', 'message' => 'Status gagal diverifikasi di database. Pastikan nilai status sesuai skema database hosting.'], 500);
            }

            Notif::notifyStatusTransition($current, $status, $_SESSION['knrp'] ?? null);
            AuditLog::statusChange('fabrication_request', $id, $current['status'], $status);
            $this->jsonResponse([
                'status'      => 'success',
                'message'     => "Status laporan berhasil diubah ke \"$status\" (" . Security::formatDateTime($updated['status_updated_at'] ?? ($updated['updated_at'] ?? Security::nowDateTime()), '-', true) . ').',
                'data'        => RequestModel::enrichRow($updated),
                'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
            ]);
        } elseif ($action === 'assign_welder') {
            $id = (int) ($_POST['id'] ?? 0);
            $welderId = (int) ($_POST['welder_id'] ?? 0);
            $current = $requestModel->getById($id);
            $welder = $this->model('WelderModel')->getWelderById($welderId);
            if (!$current || !$welder) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Laporan atau welder tidak ditemukan.'], 422);
            }

            $ok = $requestModel->assignWelder($id, $welderId);
            if (!$ok) {
                error_log('Ajax assign_welder failed for id=' . $id . ' welder_id=' . $welderId . ' err=' . $requestModel->getLastError());
                $this->jsonResponse(['status' => 'error', 'message' => 'Gagal menugaskan welder ke database. Periksa log server.'], 500);
            }

            $updated = $requestModel->getById($id);
            if (!$updated || (int) ($updated['welder_id'] ?? 0) !== $welderId) {
                error_log('Ajax assign_welder verification mismatch for id=' . $id);
                $this->jsonResponse(['status' => 'error', 'message' => 'Penugasan welder gagal diverifikasi di database.'], 500);
            }

            Notif::notifyStatusTransition($current, 'Ditugaskan', $_SESSION['knrp'] ?? null, $welderId);
            AuditLog::statusChange('fabrication_request', $id, $current['status'], 'Ditugaskan');
            $this->jsonResponse([
                'status'      => 'success',
                'message'     => "Welder {$welder['nama']} berhasil ditugaskan (" . Security::formatDateTime($updated['assigned_at'] ?? ($updated['updated_at'] ?? Security::nowDateTime()), '-', true) . ').',
                'data'        => RequestModel::enrichRow($updated),
                'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
            ]);
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $snapshot = $id ? $requestModel->getById($id) : null;
            if ($id && $snapshot && $requestModel->adminDeleteRequest($id)) {
                AuditLog::delete('fabrication_request', $id, [
                    'description' => $snapshot['description'] ?? '',
                    'status'      => $snapshot['status'] ?? '',
                    'created_at'  => $snapshot['created_at'] ?? null,
                    'lokasi'      => $snapshot['lokasi'] ?? '',
                ]);
                $this->jsonResponse([
                    'status'      => 'success',
                    'message'     => 'Laporan berhasil dihapus (' . Security::formatDateTime(Security::nowDateTime(), '-', true) . ').',
                    'deleted_id'  => $id,
                    'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
                ]);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Laporan tidak ditemukan.'], 404);
        } elseif ($action === 'bulk_delete') {
            $ids = $_POST['ids'] ?? [];
            if (!is_array($ids)) {
                $ids = array_filter(array_map('trim', explode(',', (string) $ids)));
            }
            if (empty($ids)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Tidak ada data laporan yang dipilih.'], 422);
            }
            $cleanIds = array_values(array_filter(array_map('intval', $ids), static fn($v) => $v > 0));
            $deletedCount = $requestModel->adminBulkDeleteRequests($cleanIds);
            $tsStr = Security::formatDateTime(Security::nowDateTime(), '-', true);
            AuditLog::log('DELETE', 'fabrication_request', 0, ['ids' => $cleanIds], ['deleted_at' => Security::nowDateTime()], "$deletedCount laporan dihapus secara massal pada $tsStr.");
            $this->jsonResponse([
                'status'        => 'success',
                'message'       => "$deletedCount data laporan berhasil dihapus ($tsStr).",
                'deleted_count' => $deletedCount,
                'server_time'   => $tsStr,
            ]);
        } elseif ($action === 'edit_foto') {
            $id = (int) ($_POST['id'] ?? 0);
            $request = $requestModel->getById($id);
            if (!$request) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Laporan tidak ditemukan.'], 404);
            }

            $newFoto = null;
            $requestFile = $this->pickUploadedFile(['foto', 'photo']);
            if ($requestFile !== null) {
                $err = null;
                $newFoto = $this->handleFileUpload($requestFile, 'uploads/requests', $err);
                if ($newFoto === null) {
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah foto request.'], 422);
                }
            }

            $newResultFoto = null;
            $resultFile = $this->pickUploadedFile(['result_photo', 'foto_hasil']);
            if ($resultFile !== null) {
                $err = null;
                $newResultFoto = $this->handleFileUpload($resultFile, 'uploads/results', $err);
                if ($newResultFoto === null) {
                    if ($newFoto !== null) {
                        Security::deleteFile($newFoto);
                    }
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah foto hasil pengerjaan.'], 422);
                }
            }

            $removePhoto = !empty($_POST['remove_photo']);
            $removeResultPhoto = !empty($_POST['remove_result_photo']);

            if ($newFoto === null && !$removePhoto && $newResultFoto === null && !$removeResultPhoto) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Pilih minimal satu foto untuk diunggah atau dihapus.'], 422);
            }

            $ok = $requestModel->updatePhotos($id, [
                'photo'               => $newFoto,
                'remove_photo'        => $removePhoto,
                'result_photo'        => $newResultFoto,
                'remove_result_photo' => $removeResultPhoto,
            ]);

            if ($ok) {
                $updated = $requestModel->getById($id);
                AuditLog::update('fabrication_request', $id, [
                    'photo'        => $request['photo'] ?? null,
                    'result_photo' => $request['result_photo'] ?? null,
                ], [
                    'photo'        => $newFoto ?? ($removePhoto ? null : ($request['photo'] ?? null)),
                    'result_photo' => $newResultFoto ?? ($removeResultPhoto ? null : ($request['result_photo'] ?? null)),
                    'updated_at'   => $updated['updated_at'] ?? Security::nowDateTime(),
                ]);
                $this->jsonResponse([
                    'status'      => 'success',
                    'message'     => 'Foto laporan berhasil diperbarui (' . Security::formatDateTime($updated['updated_at'] ?? Security::nowDateTime(), '-', true) . ').',
                    'data'        => $updated ? RequestModel::enrichRow($updated) : null,
                    'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
                ]);
            }
            if ($newFoto !== null) {
                Security::deleteFile($newFoto);
            }
            if ($newResultFoto !== null) {
                Security::deleteFile($newResultFoto);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Gagal memperbarui foto laporan.'], 500);
        } elseif ($action === 'delete_photo') {
            $id = (int) ($_POST['id'] ?? 0);
            $target = trim($_POST['target'] ?? '');
            $request = $requestModel->getById($id);
            if (!$request || !in_array($target, ['photo', 'result_photo'], true)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Parameter penghapusan foto tidak valid.'], 422);
            }

            $ok = $requestModel->updatePhotos($id, [
                'remove_photo'        => $target === 'photo',
                'remove_result_photo' => $target === 'result_photo',
            ]);
            if ($ok) {
                $updated = $requestModel->getById($id);
                AuditLog::update('fabrication_request', $id, [$target => $request[$target] ?? null], [$target => null, 'updated_at' => $updated['updated_at'] ?? Security::nowDateTime()]);
                $this->jsonResponse([
                    'status'      => 'success',
                    'message'     => 'Foto berhasil dihapus (' . Security::formatDateTime($updated['updated_at'] ?? Security::nowDateTime(), '-', true) . ').',
                    'data'        => $updated ? RequestModel::enrichRow($updated) : null,
                    'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
                ]);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Gagal menghapus foto.'], 500);
        } elseif ($action === 'get_detail') {
            $id = (int) ($_POST['id'] ?? 0);
            $item = $requestModel->getById($id);
            if (!$item) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Laporan tidak ditemukan.'], 404);
            }
            $this->jsonResponse(['status' => 'success', 'data' => RequestModel::enrichRow($item)]);
        } elseif ($action === 'get_all') {
            $rows = array_map([RequestModel::class, 'enrichRow'], $requestModel->getLatestRequests(200));
            $this->jsonResponse(['status' => 'success', 'data' => $rows]);
        }

        $this->jsonResponse(['status' => 'error', 'message' => 'Aksi tidak valid.'], 400);
    }

    public function manage_reports()
    {
        $this->manage_requests();
    }

    /**
     * Endpoint sinkronisasi real-time untuk Admin, Welder, dan User.
     * Melepas session lock segera setelah membaca identitas agar tidak memblokir request lain.
     */
    public function sync_requests()
    {
        $role = (string) ($_SESSION['role'] ?? 'user');
        $knrp = (string) ($_SESSION['knrp'] ?? '');
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $welderId = (int) ($_SESSION['welder_id'] ?? 0);
        $lastVersion = trim((string) ($_POST['last_version'] ?? ''));

        // Release PHP session lock immediately so polling never stalls concurrent requests
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $requestModel = $this->model('RequestModel');
        if ($role === 'welder' && $welderId <= 0) {
            $welder = $this->model('WelderModel')->getWelderForUser($knrp, $userId);
            $welderId = (int) ($welder['id'] ?? 0);
        }

        if ($role === 'admin') {
            $rawRows = $requestModel->getAllRequests();
        } elseif ($role === 'welder') {
            $rawRows = $welderId > 0 ? $requestModel->getRequestsByWelder($welderId) : [];
        } else {
            $rawRows = $requestModel->getRequestsByUser($knrp);
        }

        $enriched = array_map([RequestModel::class, 'enrichRow'], $rawRows);

        $signatureParts = [];
        foreach ($enriched as $r) {
            $signatureParts[] = implode('|', [
                $r['id'],
                $r['status'] ?? '',
                $r['month'] ?? '',
                $r['description'] ?? '',
                $r['qty'] ?? 1,
                $r['keperluan'] ?? '',
                $r['lokasi'] ?? '',
                $r['welder_id'] ?? 0,
                $r['welder_nama'] ?? '',
                $r['remark'] ?? '',
                $r['photo'] ?? '',
                $r['result_photo'] ?? '',
                $r['created_at'] ?? '',
                $r['updated_at'] ?? '',
                $r['status_updated_at'] ?? '',
                $r['verified_at'] ?? '',
                $r['assigned_at'] ?? '',
                $r['started_at'] ?? '',
                $r['completed_at'] ?? '',
                $r['close_date'] ?? '',
                $r['interest'] ?? '',
                $r['responsibility'] ?? '',
                $r['attitude'] ?? '',
                $r['assessment_notes'] ?? '',
            ]);
        }
        $version = hash('sha256', implode(';', $signatureParts));

        $notifUnread = 0;
        $unreadNotifs = [];
        if ($knrp !== '') {
            try {
                $notifUnread = Notif::countUnread($knrp);
                $unreadNotifs = array_map(static function ($n) {
                    $n['created_at_fmt'] = Security::formatDateTime($n['created_at'] ?? null, '-', true);
                    return $n;
                }, Notif::getUnread($knrp, 8));
            } catch (Throwable $e) {
                $notifUnread = 0;
                $unreadNotifs = [];
            }
        }
        $notifSig = hash('sha256', $notifUnread . '|' . implode(',', array_column($unreadNotifs, 'id')));
        $serverTime = Security::formatDateTime(Security::nowDateTime(), '-', true);

        if ($lastVersion !== '' && hash_equals($version, $lastVersion)) {
            $this->jsonResponse([
                'status'        => 'unchanged',
                'version'       => $version,
                'server_time'   => $serverTime,
                'notif_unread'  => $notifUnread,
                'notif_sig'     => $notifSig,
                'notifications' => $unreadNotifs,
            ]);
        }

        // Compute KPI stats consistently per role
        $total = count($enriched);
        $menunggu = 0;
        $proses = 0;
        $selesai = 0;
        $ditugaskan = 0;
        $dalamProses = 0;
        foreach ($enriched as $r) {
            $st = $r['status'] ?? '';
            if (in_array($st, ['Draft', 'Open', 'Diajukan', 'Pending', 'Diverifikasi'], true)) {
                $menunggu++;
            } elseif (in_array($st, ['Ditugaskan', 'Dalam Proses', 'Progress'], true)) {
                $proses++;
                if ($st === 'Ditugaskan') {
                    $ditugaskan++;
                } else {
                    $dalamProses++;
                }
            } elseif (in_array($st, ['Selesai', 'Ditutup', 'Approved'], true)) {
                $selesai++;
            }
        }

        $payload = [
            'status'        => 'updated',
            'role'          => $role,
            'version'       => $version,
            'server_time'   => $serverTime,
            'stats'         => [
                'total'        => $total,
                'menunggu'     => $menunggu,
                'proses'       => $proses,
                'selesai'      => $selesai,
                'ditugaskan'   => $ditugaskan,
                'dalam_proses' => $dalamProses,
            ],
            'data'          => $enriched,
            'notif_unread'  => $notifUnread,
            'notif_sig'     => $notifSig,
            'notifications' => $unreadNotifs,
        ];

        if ($role === 'admin') {
            $monthCounts = $requestModel->getMonthlyCounts();
            $payload['chart'] = [
                'month_labels'  => array_keys($monthCounts),
                'month_values'  => array_values($monthCounts),
                'status_labels' => ['Menunggu', 'Proses', 'Selesai'],
                'status_values' => [$menunggu, $proses, $selesai],
            ];
        }

        $this->jsonResponse($payload);
    }

    /**
     * Endpoint riwayat aktivitas CRUD & perubahan status laporan dari audit_logs.
     */
    public function request_history()
    {
        $role = (string) ($_SESSION['role'] ?? 'user');
        $knrp = (string) ($_SESSION['knrp'] ?? '');
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $welderId = (int) ($_SESSION['welder_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? 'by_request');

        if ($action === 'recent_logs') {
            if ($role !== 'admin') {
                $this->jsonResponse(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
            }
            $logs = AuditLog::getRecentByEntity('fabrication_request', 60);
            $formatted = array_map(static function ($row) {
                $row['created_at_full'] = Security::formatDateTime($row['created_at'] ?? null, '-', true);
                return $row;
            }, $logs);
            $this->jsonResponse([
                'status'      => 'success',
                'data'        => $formatted,
                'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
            ]);
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            $this->jsonResponse(['status' => 'error', 'message' => 'ID laporan tidak valid.'], 422);
        }

        $requestModel = $this->model('RequestModel');
        $item = $requestModel->getById($id);
        if (!$item) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Laporan tidak ditemukan.'], 404);
        }

        if ($role === 'welder') {
            if ($welderId <= 0) {
                $welder = $this->model('WelderModel')->getWelderForUser($knrp, $userId);
                $welderId = (int) ($welder['id'] ?? 0);
            }
            if ((int) ($item['welder_id'] ?? 0) !== $welderId) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
            }
        } elseif ($role === 'user' && ($item['request_by_knrp'] ?? '') !== $knrp) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
        }

        $logs = AuditLog::getByEntityId('fabrication_request', $id, 30);
        $formatted = array_map(static function ($row) {
            $row['created_at_full'] = Security::formatDateTime($row['created_at'] ?? null, '-', true);
            return $row;
        }, $logs);

        $this->jsonResponse([
            'status'      => 'success',
            'request'     => RequestModel::enrichRow($item),
            'data'        => $formatted,
            'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
        ]);
    }

    /**
     * Endpoint AJAX CRUD khusus pengguna (tanpa reload halaman).
     */
    public function user_requests()
    {
        if (($_SESSION['role'] ?? '') !== 'user') {
            $this->jsonResponse(['status' => 'error', 'message' => 'Akses ditolak. Khusus pengguna.'], 403);
        }

        $requestModel = $this->model('RequestModel');
        $knrp = (string) ($_SESSION['knrp'] ?? '');
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $check = $requestModel->checkStatus($id, $knrp);
            if (!$check || !Security::canUserEdit($check['status'])) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Permohonan tidak ditemukan atau sudah diproses sehingga tidak dapat diubah.'], 409);
            }

            $month = Security::normalizeMonthLabel($_POST['month'] ?? ($check['month'] ?? ''));
            $description = trim($_POST['description'] ?? '');
            $keperluan = trim($_POST['keperluan'] ?? '');
            $lokasi = trim($_POST['lokasi'] ?? '');
            $qty = max(1, (int) ($_POST['qty'] ?? 1));

            if ($description === '' || $keperluan === '' || $lokasi === '') {
                $this->jsonResponse(['status' => 'error', 'message' => 'Deskripsi, keperluan, dan lokasi wajib diisi.'], 422);
            }

            $removePhoto = !empty($_POST['remove_photo']);
            $photoPath = null;
            if (!empty($_FILES['photo']['name'])) {
                $err = null;
                $photoPath = $this->handleFileUpload($_FILES['photo'], 'uploads/requests', $err);
                if ($photoPath === null) {
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah foto.'], 422);
                }
            }

            $updated = $requestModel->updateRequest([
                'id'              => $id,
                'month'           => $month,
                'description'     => $description,
                'qty'             => $qty,
                'keperluan'       => $keperluan,
                'lokasi'          => $lokasi,
                'photo'           => $photoPath,
                'remove_photo'    => $removePhoto,
                'request_by_knrp' => $knrp,
            ]);

            if ($updated) {
                if (($photoPath !== null || $removePhoto) && !empty($check['photo']) && $check['photo'] !== $photoPath) {
                    Security::deleteFile($check['photo']);
                }
                $latest = $requestModel->getById($id);
                AuditLog::update('fabrication_request', $id, $check, [
                    'month'       => $month,
                    'description' => $description,
                    'qty'         => $qty,
                    'keperluan'   => $keperluan,
                    'lokasi'      => $lokasi,
                    'updated_at'  => $latest['updated_at'] ?? Security::nowDateTime(),
                ]);
                $this->jsonResponse([
                    'status'      => 'success',
                    'message'     => 'Permohonan berhasil diperbarui (' . Security::formatDateTime($latest['updated_at'] ?? Security::nowDateTime(), '-', true) . ').',
                    'data'        => $latest ? RequestModel::enrichRow($latest) : null,
                    'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
                ]);
            }

            if ($photoPath !== null) {
                Security::deleteFile($photoPath);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Gagal memperbarui permohonan.'], 500);
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $check = $requestModel->checkStatus($id, $knrp);
            if (!$check || !Security::canUserEdit($check['status'])) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Permohonan tidak dapat dihapus karena sudah diproses.'], 409);
            }

            if ($requestModel->deleteRequest($id, $knrp)) {
                if (!empty($check['photo'])) {
                    Security::deleteFile($check['photo']);
                }
                if (!empty($check['result_photo'])) {
                    Security::deleteFile($check['result_photo']);
                }
                AuditLog::delete('fabrication_request', $id, [
                    'description' => $check['description'] ?? '',
                    'status'      => $check['status'] ?? '',
                    'created_at'  => $check['created_at'] ?? null,
                    'lokasi'      => $check['lokasi'] ?? '',
                ]);
                $this->jsonResponse([
                    'status'      => 'success',
                    'message'     => 'Permohonan berhasil dihapus (' . Security::formatDateTime(Security::nowDateTime(), '-', true) . ').',
                    'deleted_id'  => $id,
                    'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
                ]);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Gagal menghapus permohonan.'], 500);
        } elseif ($action === 'rate') {
            $id = (int) ($_POST['id'] ?? 0);
            $request = $requestModel->getById($id);
            if (!$request || $request['status'] !== 'Selesai' || ($request['request_by_knrp'] ?? '') !== $knrp) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Tidak dapat menyimpan penilaian untuk laporan ini.'], 409);
            }

            $interest = (int) ($_POST['interest'] ?? 0);
            $responsibility = (int) ($_POST['responsibility'] ?? 0);
            $attitude = (int) ($_POST['attitude'] ?? 0);
            if ($interest < 1 || $interest > 4 || $responsibility < 1 || $responsibility > 4 || $attitude < 1 || $attitude > 4) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Nilai penilaian harus berada pada skala 1 sampai 4.'], 422);
            }

            $saved = $requestModel->rateRequest([
                'request_id'     => $id,
                'welder_id'      => $request['welder_id'],
                'evaluator_knrp' => $knrp,
                'interest'       => $interest,
                'responsibility' => $responsibility,
                'attitude'       => $attitude,
                'notes'          => trim($_POST['notes'] ?? ''),
            ]);

            if ($saved) {
                $latest = $requestModel->getById($id);
                Notif::notifyStatusTransition($request, 'Ditutup', $knrp);
                AuditLog::statusChange('fabrication_request', $id, 'Selesai', 'Ditutup');
                $this->jsonResponse([
                    'status'      => 'success',
                    'message'     => 'Penilaian berhasil disimpan & laporan ditutup (' . Security::formatDateTime($latest['close_date'] ?? Security::nowDateTime(), '-', true) . ').',
                    'data'        => $latest ? RequestModel::enrichRow($latest) : null,
                    'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
                ]);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Penilaian untuk laporan ini sudah pernah disimpan.'], 409);
        } elseif ($action === 'get_detail') {
            $id = (int) ($_POST['id'] ?? 0);
            $item = $requestModel->getById($id);
            if (!$item || ($item['request_by_knrp'] ?? '') !== $knrp) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Permohonan tidak ditemukan.'], 404);
            }
            $this->jsonResponse(['status' => 'success', 'data' => RequestModel::enrichRow($item)]);
        }

        $this->jsonResponse(['status' => 'error', 'message' => 'Aksi tidak valid.'], 400);
    }

    /**
     * Endpoint AJAX khusus welder (tanpa reload halaman).
     */
    public function welder_requests()
    {
        if (($_SESSION['role'] ?? '') !== 'welder') {
            $this->jsonResponse(['status' => 'error', 'message' => 'Akses ditolak. Khusus welder.'], 403);
        }

        $requestModel = $this->model('RequestModel');
        $welderModel = $this->model('WelderModel');
        $knrp = (string) ($_SESSION['knrp'] ?? '');
        $welder = $welderModel->getWelderForUser($knrp, (int) ($_SESSION['user_id'] ?? 0));
        $welderId = (int) ($_SESSION['welder_id'] ?? ($welder['id'] ?? 0));
        if ($welderId > 0) {
            $_SESSION['welder_id'] = $welderId;
        }

        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'update_status') {
            $id = (int) ($_POST['id'] ?? 0);
            $newStatus = trim($_POST['status'] ?? '');
            $remark = isset($_POST['remark']) ? trim($_POST['remark']) : null;
            $owned = $welderId ? $requestModel->getByIdAndWelder($id, $welderId) : null;
            $allowed = [
                'Dalam Proses' => ['Ditugaskan'],
                'Selesai'      => ['Dalam Proses'],
            ];

            if (!$owned || !isset($allowed[$newStatus]) || !in_array($owned['status'], $allowed[$newStatus], true)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Status pekerjaan tidak valid atau tidak dapat diubah.'], 409);
            }

            $resultPhoto = null;
            if ($newStatus === 'Selesai' && !empty($_FILES['result_photo']['name'])) {
                $err = null;
                $resultPhoto = $this->handleFileUpload($_FILES['result_photo'], 'uploads/results', $err);
                if ($resultPhoto === null) {
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah foto hasil pengerjaan.'], 422);
                }
            }

            $remarkToSave = ($remark !== null && $remark !== '') ? $remark : null;
            $updated = $requestModel->updateStatus($id, $newStatus, $knrp, $remarkToSave);
            if ($updated && $resultPhoto !== null) {
                $requestModel->updateResultPhoto($id, $resultPhoto);
            } elseif (!$updated && $resultPhoto !== null) {
                Security::deleteFile($resultPhoto);
            }

            if ($updated) {
                $latest = $requestModel->getById($id);
                Notif::notifyStatusTransition($owned, $newStatus, $knrp, $welderId);
                AuditLog::statusChange('fabrication_request', $id, $owned['status'], $newStatus);
                $this->jsonResponse([
                    'status'      => 'success',
                    'message'     => "Status pekerjaan berhasil diubah menjadi \"$newStatus\" (" . Security::formatDateTime($latest['status_updated_at'] ?? Security::nowDateTime(), '-', true) . ').',
                    'data'        => $latest ? RequestModel::enrichRow($latest) : null,
                    'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
                ]);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Gagal memperbarui status pekerjaan.'], 500);
        } elseif ($action === 'upload_result_photo') {
            $id = (int) ($_POST['id'] ?? 0);
            $owned = $welderId ? $requestModel->getByIdAndWelder($id, $welderId) : null;
            if (!$owned || !in_array($owned['status'] ?? '', ['Dalam Proses', 'Selesai'], true)) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Tugas tidak ditemukan atau belum dalam tahap pengerjaan.'], 409);
            }

            $newResultPhoto = null;
            if (!empty($_FILES['result_photo']['name'])) {
                $err = null;
                $newResultPhoto = $this->handleFileUpload($_FILES['result_photo'], 'uploads/results', $err);
                if ($newResultPhoto === null) {
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah foto hasil pengerjaan.'], 422);
                }
            }
            $removeResultPhoto = !empty($_POST['remove_result_photo']);
            if ($newResultPhoto === null && !$removeResultPhoto) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Pilih foto hasil pengerjaan atau centang hapus foto.'], 422);
            }

            if ($requestModel->updatePhotos($id, [
                'result_photo'        => $newResultPhoto,
                'remove_result_photo' => $removeResultPhoto,
            ])) {
                $latest = $requestModel->getById($id);
                AuditLog::update('fabrication_request', $id, ['result_photo' => $owned['result_photo'] ?? null], [
                    'result_photo' => $newResultPhoto ?? null,
                    'updated_at'   => $latest['updated_at'] ?? Security::nowDateTime(),
                ]);
                $this->jsonResponse([
                    'status'      => 'success',
                    'message'     => 'Foto hasil pengerjaan berhasil diperbarui (' . Security::formatDateTime($latest['updated_at'] ?? Security::nowDateTime(), '-', true) . ').',
                    'data'        => $latest ? RequestModel::enrichRow($latest) : null,
                    'server_time' => Security::formatDateTime(Security::nowDateTime(), '-', true),
                ]);
            }
            if ($newResultPhoto !== null) {
                Security::deleteFile($newResultPhoto);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Gagal memperbarui foto hasil pengerjaan.'], 500);
        } elseif ($action === 'get_detail') {
            $id = (int) ($_POST['id'] ?? 0);
            $item = $welderId ? $requestModel->getByIdAndWelder($id, $welderId) : null;
            if (!$item) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Tugas tidak ditemukan.'], 404);
            }
            $full = $requestModel->getById($id);
            $this->jsonResponse(['status' => 'success', 'data' => RequestModel::enrichRow($full ?: $item)]);
        }

        $this->jsonResponse(['status' => 'error', 'message' => 'Aksi tidak valid.'], 400);
    }

    public function manage_news()
    {
        $this->requireAdmin();
        $newsModel = $this->model('NewsModel');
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
                $this->jsonResponse(['status' => 'error', 'message' => 'Judul, kategori, dan konten berita wajib diisi.'], 422);
            }

            $thumbnailPath = null;
            if (!empty($_FILES['thumbnail']['name'])) {
                $err = null;
                $thumbnailPath = $this->handleFileUpload($_FILES['thumbnail'], 'uploads/news', $err);
                if ($thumbnailPath === null) {
                    $this->jsonResponse(['status' => 'error', 'message' => $err ?: 'Gagal mengunggah thumbnail.'], 422);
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
                $newsModel->addNews($payload);
                AuditLog::create('news', $newsModel->getLastInsertId(), ['title' => $title, 'status' => $status]);
                $this->jsonResponse(['status' => 'success', 'message' => 'Berita berhasil ditambahkan.']);
            } elseif ($id > 0) {
                $newsModel->updateNews($id, $payload);
                AuditLog::update('news', $id, [], ['title' => $title, 'status' => $status]);
                $this->jsonResponse(['status' => 'success', 'message' => 'Berita berhasil diperbarui.']);
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id && $newsModel->deleteNews($id)) {
                AuditLog::delete('news', $id);
                $this->jsonResponse(['status' => 'success', 'message' => 'Berita berhasil dihapus.']);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Berita tidak ditemukan.'], 404);
        } elseif ($action === 'get_all') {
            $this->jsonResponse(['status' => 'success', 'data' => $newsModel->getAllNews()]);
        }

        $this->jsonResponse(['status' => 'error', 'message' => 'Aksi tidak valid.'], 400);
    }
}
