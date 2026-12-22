<?php
class DashboardController extends Controller
{
    public function __construct()
    {
        $this->requireRole('user');
    }

    public function index()
    {
        $data = $this->pullFlash();
        $requestModel = $this->model('RequestModel');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
            if (!Security::validateRequest()) {
                $this->setFlash('Permintaan tidak valid (CSRF). Silakan muat ulang halaman.', 'danger');
                $this->redirect('dashboard');
            }

            $action = $_POST['action'];

            if ($action === 'create') {
                $result = $this->processCreateRequest($requestModel);
                $this->setFlash($result['message'], $result['type']);
                $this->redirect('dashboard');
            } elseif ($action === 'update') {
                $id = (int) ($_POST['id'] ?? 0);
                $check = $requestModel->checkStatus($id, $_SESSION['knrp']);
                $month = Security::normalizeMonthLabel($_POST['month'] ?? ($check['month'] ?? ''));
                $description = trim($_POST['description'] ?? '');
                $keperluan = trim($_POST['keperluan'] ?? '');
                $lokasi = trim($_POST['lokasi'] ?? '');
                $qty = max(1, (int) ($_POST['qty'] ?? 1));

                if (!$check || !Security::canUserEdit($check['status'])) {
                    $this->setFlash('Permohonan tidak ditemukan atau sudah dalam tahap proses sehingga tidak dapat diubah.', 'warning');
                    $this->redirect('dashboard');
                }

                if ($description === '' || $keperluan === '' || $lokasi === '') {
                    $this->setFlash('Deskripsi, keperluan, dan lokasi wajib diisi.', 'danger');
                    $this->redirect('dashboard');
                }

                $removePhoto = !empty($_POST['remove_photo']);
                $photoPath = null;
                if (!empty($_FILES['photo']['name'])) {
                    $uploadErr = null;
                    $photoPath = Security::storeImage($_FILES['photo'], 'uploads/requests', $uploadErr);
                    if ($photoPath === null) {
                        $this->setFlash($uploadErr ?: 'Gagal mengunggah foto.', 'danger');
                        $this->redirect('dashboard');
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
                    'request_by_knrp' => $_SESSION['knrp'],
                ]);

                if ($updated) {
                    if (($photoPath !== null || $removePhoto) && !empty($check['photo']) && $check['photo'] !== $photoPath) {
                        Security::deleteFile($check['photo']);
                    }
                    $tsStr = Security::formatDateTime(Security::nowDateTime(), '-', true);
                    AuditLog::update('fabrication_request', $id, $check, ['month' => $month, 'description' => $description, 'qty' => $qty, 'updated_at' => Security::nowDateTime()]);
                    $this->setFlash("Permohonan berhasil diperbarui ($tsStr).", 'success');
                } else {
                    if ($photoPath !== null) {
                        Security::deleteFile($photoPath);
                    }
                    $this->setFlash('Gagal memperbarui permohonan.', 'danger');
                }
                $this->redirect('dashboard');
            } elseif ($action === 'delete') {
                $id = (int) ($_POST['id'] ?? 0);
                $check = $requestModel->checkStatus($id, $_SESSION['knrp']);
                if ($check && Security::canUserEdit($check['status'])) {
                    if ($requestModel->deleteRequest($id, $_SESSION['knrp'])) {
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
                        $this->setFlash('Permohonan berhasil dibatalkan dan dihapus (' . Security::formatDateTime(Security::nowDateTime(), '-', true) . ').', 'success');
                    } else {
                        $this->setFlash('Gagal menghapus permohonan.', 'danger');
                    }
                } else {
                    $this->setFlash('Permohonan tidak dapat dihapus karena sudah diproses.', 'warning');
                }
                $this->redirect('dashboard');
            } elseif ($action === 'rate') {
                $id = (int) ($_POST['id'] ?? 0);
                $request = $requestModel->getById($id);
                if ($request && $request['status'] === 'Selesai' && $request['request_by_knrp'] === $_SESSION['knrp']) {
                    $interest = (int) ($_POST['interest'] ?? 0);
                    $responsibility = (int) ($_POST['responsibility'] ?? 0);
                    $attitude = (int) ($_POST['attitude'] ?? 0);

                    if ($interest < 1 || $interest > 4 || $responsibility < 1 || $responsibility > 4 || $attitude < 1 || $attitude > 4) {
                        $this->setFlash('Nilai penilaian harus berada pada skala 1 sampai 4.', 'danger');
                        $this->redirect('dashboard');
                    }

                    $saved = $requestModel->rateRequest([
                        'request_id'     => $id,
                        'welder_id'      => $request['welder_id'],
                        'evaluator_knrp' => $_SESSION['knrp'],
                        'interest'       => $interest,
                        'responsibility' => $responsibility,
                        'attitude'       => $attitude,
                        'notes'          => trim($_POST['notes'] ?? ''),
                    ]);

                    if ($saved) {
                        Notif::notifyStatusTransition($request, 'Ditutup', $_SESSION['knrp']);
                        AuditLog::statusChange('fabrication_request', $id, 'Selesai', 'Ditutup');
                        $this->setFlash('Penilaian berhasil disimpan dan laporan telah ditutup (' . Security::formatDateTime(Security::nowDateTime(), '-', true) . ').', 'success');
                    } else {
                        $this->setFlash('Penilaian untuk laporan ini sudah pernah disimpan.', 'warning');
                    }
                } else {
                    $this->setFlash('Tidak dapat menyimpan penilaian untuk laporan ini.', 'danger');
                }
                $this->redirect('dashboard');
            }
        }

        $data['requests'] = $requestModel->getRequestsByUser($_SESSION['knrp']);
        $this->renderDashboard($data);
    }

    public function form()
    {
        $data = $this->pullFlash();
        $requestModel = $this->model('RequestModel');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateRequest()) {
                $data['message'] = 'Permintaan tidak valid (CSRF). Silakan muat ulang halaman.';
                $data['message_type'] = 'danger';
            } else {
                $result = $this->processCreateRequest($requestModel);
                if ($result['type'] === 'success') {
                    $this->setFlash($result['message'], 'success');
                    $this->redirect('dashboard');
                }
                $data['message'] = $result['message'];
                $data['message_type'] = $result['type'];
            }
        }

        $headerData = array_merge($data, ['page_title' => 'Formulir Request']);
        $this->view('templates/header', $headerData);
        $this->view('templates/sidebar', $headerData);
        $this->view('dashboard/form', $data);
        $this->view('templates/footer');
    }

    private function processCreateRequest($requestModel): array
    {
        $month = Security::normalizeMonthLabel($_POST['month'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $keperluan = trim($_POST['keperluan'] ?? '');
        $lokasi = trim($_POST['lokasi'] ?? '');
        $qty = max(1, (int) ($_POST['qty'] ?? 1));

        if ($description === '' || $keperluan === '' || $lokasi === '') {
            return ['message' => 'Deskripsi, keperluan, dan lokasi wajib diisi.', 'type' => 'danger'];
        }

        $photoPath = null;
        if (!empty($_FILES['photo']['name'])) {
            $uploadErr = null;
            $photoPath = Security::storeImage($_FILES['photo'], 'uploads/requests', $uploadErr);
            if ($photoPath === null) {
                return ['message' => $uploadErr ?: 'Berkas foto tidak valid.', 'type' => 'danger'];
            }
        }

        $inserted = $requestModel->addRequest([
            'month'           => $month,
            'description'     => $description,
            'qty'             => $qty,
            'keperluan'       => $keperluan,
            'lokasi'          => $lokasi,
            'request_by_knrp' => $_SESSION['knrp'],
            'photo'           => $photoPath,
            'status'          => 'Diajukan',
        ]);

        if ($inserted) {
            $newId = $requestModel->getLastInsertId();
            $created = $requestModel->getById($newId);
            $tsStr = Security::formatDateTime($created['created_at'] ?? Security::nowDateTime(), '-', true);
            AuditLog::create('fabrication_request', $newId, [
                'month'       => $month,
                'description' => $description,
                'created_at'  => $created['created_at'] ?? Security::nowDateTime(),
            ]);
            Notif::notifyActiveAdmins(
                'Permohonan Fabrikasi Baru',
                ($_SESSION['nama'] ?? $_SESSION['knrp']) . " mengajukan permohonan baru ($tsStr): " . mb_strimwidth($description, 0, 60, '...'),
                'info',
                '/admin'
            );
            return ['message' => "Permohonan berhasil diajukan pada $tsStr dan menunggu verifikasi admin.", 'type' => 'success'];
        }

        if ($photoPath !== null) {
            Security::deleteFile($photoPath);
        }
        return ['message' => 'Gagal menyimpan permohonan ke database.', 'type' => 'danger'];
    }

    private function renderDashboard($data)
    {
        $headerData = array_merge($data, ['page_title' => 'Dashboard User']);
        $this->view('templates/header', $headerData);
        $this->view('templates/sidebar', $headerData);
        $this->view('dashboard/user', $data);
        $this->view('templates/footer');
    }
}
