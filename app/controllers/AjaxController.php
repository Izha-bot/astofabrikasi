<?php
class AjaxController extends Controller
{
    public function __construct()
    {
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
            $this->jsonResponse([
                'status' => 'success',
                'unread' => Notif::countUnread($knrp),
                'data'   => Notif::getAll($knrp, 20),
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
            $month = trim($_POST['month'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $keperluan = trim($_POST['keperluan'] ?? '');
            $lokasi = trim($_POST['lokasi'] ?? '');
            $qty = max(1, (int) ($_POST['qty'] ?? 1));
            $welderId = (int) ($_POST['welder_id'] ?? 0);
            $status = Security::normalizeStatus(trim($_POST['status'] ?? 'Diajukan')) ?? 'Diajukan';
            $remark = trim($_POST['remark'] ?? '');

            if ($month === '' || $description === '' || $keperluan === '' || $lokasi === '') {
                $this->jsonResponse(['status' => 'error', 'message' => 'Bulan, deskripsi, keperluan, dan lokasi wajib diisi.'], 422);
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
                'status'          => $status,
                'welder_id'       => $welderId,
                'remark'          => $remark,
                'photo'           => $foto,
                'result_photo'    => $resultFoto,
            ]);

            if ($ok) {
                AuditLog::create('fabrication_request', $requestModel->getLastInsertId(), [
                    'description'  => $description,
                    'status'       => $status,
                    'photo'        => $foto,
                    'result_photo' => $resultFoto,
                ]);
                $this->jsonResponse(['status' => 'success', 'message' => 'Laporan fabrikasi berhasil ditambahkan.']);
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

            $month = trim($_POST['month'] ?? $request['month']);
            $description = trim($_POST['description'] ?? $request['description']);
            $keperluan = trim($_POST['keperluan'] ?? $request['keperluan']);
            $lokasi = trim($_POST['lokasi'] ?? $request['lokasi']);
            $qty = max(1, (int) ($_POST['qty'] ?? $request['qty']));
            $status = Security::normalizeStatus(trim($_POST['status'] ?? $request['status'])) ?? $request['status'];
            $welderId = (int) ($_POST['welder_id'] ?? ($request['welder_id'] ?? 0));
            $remark = isset($_POST['remark']) ? trim($_POST['remark']) : $request['remark'];

            if ($month === '' || $description === '' || $keperluan === '' || $lokasi === '') {
                $this->jsonResponse(['status' => 'error', 'message' => 'Bulan, deskripsi, keperluan, dan lokasi wajib diisi.'], 422);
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
                if ($status !== $request['status']) {
                    Notif::statusChanged($request['request_by_knrp'], $id, $status);
                }
                AuditLog::update('fabrication_request', $id, $request, [
                    'description'  => $description,
                    'status'       => $status,
                    'welder_id'    => $welderId,
                    'photo'        => $newFoto ?? ($removePhoto ? null : $request['photo']),
                    'result_photo' => $newResultFoto ?? ($removeResultPhoto ? null : ($request['result_photo'] ?? null)),
                ]);
                $this->jsonResponse(['status' => 'success', 'message' => 'Laporan berhasil diperbarui.']);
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

            $requestModel->updateStatus($id, $status, $_SESSION['knrp'], $remark !== '' ? $remark : null);
            Notif::statusChanged($current['request_by_knrp'], $id, $status);
            AuditLog::statusChange('fabrication_request', $id, $current['status'], $status);
            $this->jsonResponse(['status' => 'success', 'message' => "Status laporan berhasil diubah ke \"$status\"."]);
        } elseif ($action === 'assign_welder') {
            $id = (int) ($_POST['id'] ?? 0);
            $welderId = (int) ($_POST['welder_id'] ?? 0);
            $current = $requestModel->getById($id);
            $welder = $this->model('WelderModel')->getWelderById($welderId);
            if (!$current || !$welder) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Laporan atau welder tidak ditemukan.'], 422);
            }

            $requestModel->assignWelder($id, $welderId);
            Notif::statusChanged($current['request_by_knrp'], $id, 'Ditugaskan');
            AuditLog::statusChange('fabrication_request', $id, $current['status'], 'Ditugaskan');
            $this->jsonResponse(['status' => 'success', 'message' => "Welder {$welder['nama']} berhasil ditugaskan."]);
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id && $requestModel->adminDeleteRequest($id)) {
                AuditLog::delete('fabrication_request', $id);
                $this->jsonResponse(['status' => 'success', 'message' => 'Laporan berhasil dihapus.']);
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
            $deletedCount = $requestModel->adminBulkDeleteRequests($ids);
            AuditLog::log('DELETE', 'fabrication_request', 0, null, ['ids' => $ids], "$deletedCount laporan dihapus secara massal.");
            $this->jsonResponse(['status' => 'success', 'message' => "$deletedCount data laporan berhasil dihapus.", 'deleted_count' => $deletedCount]);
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
                AuditLog::update('fabrication_request', $id, [
                    'photo'        => $request['photo'] ?? null,
                    'result_photo' => $request['result_photo'] ?? null,
                ], [
                    'photo'        => $newFoto ?? ($removePhoto ? null : ($request['photo'] ?? null)),
                    'result_photo' => $newResultFoto ?? ($removeResultPhoto ? null : ($request['result_photo'] ?? null)),
                ]);
                $this->jsonResponse(['status' => 'success', 'message' => 'Foto laporan berhasil diperbarui.']);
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
                AuditLog::update('fabrication_request', $id, [$target => $request[$target] ?? null], [$target => null]);
                $this->jsonResponse(['status' => 'success', 'message' => 'Foto berhasil dihapus.']);
            }
            $this->jsonResponse(['status' => 'error', 'message' => 'Gagal menghapus foto.'], 500);
        } elseif ($action === 'get_detail') {
            $id = (int) ($_POST['id'] ?? 0);
            $item = $requestModel->getById($id);
            if (!$item) {
                $this->jsonResponse(['status' => 'error', 'message' => 'Laporan tidak ditemukan.'], 404);
            }
            $item['photo_url'] = Security::imageUrlOrFallback($item['photo'] ?? '', '');
            $item['result_photo_url'] = Security::imageUrlOrFallback($item['result_photo'] ?? '', '');
            $this->jsonResponse(['status' => 'success', 'data' => $item]);
        } elseif ($action === 'get_all') {
            $this->jsonResponse(['status' => 'success', 'data' => $requestModel->getLatestRequests(200)]);
        }

        $this->jsonResponse(['status' => 'error', 'message' => 'Aksi tidak valid.'], 400);
    }

    public function manage_reports()
    {
        $this->manage_requests();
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
