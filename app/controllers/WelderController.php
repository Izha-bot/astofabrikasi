<?php
class WelderController extends Controller
{
    public function __construct()
    {
        $this->requireRole('welder');
    }

    public function index()
    {
        $data = $this->pullFlash();
        $requestModel = $this->model('RequestModel');
        $welderModel = $this->model('WelderModel');

        $welder = $welderModel->getWelderForUser($_SESSION['knrp'] ?? '', $_SESSION['user_id'] ?? 0);
        $welderId = (int) ($_SESSION['welder_id'] ?? ($welder['id'] ?? 0));
        if ($welderId > 0) {
            $_SESSION['welder_id'] = $welderId;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Security::validateRequest()) {
                $this->setFlash('Permintaan tidak valid (CSRF). Silakan muat ulang halaman.', 'danger');
                $this->redirect('welder');
            }

            $postAction = $_POST['action'] ?? '';
            if ($postAction === 'update_status') {
                $id = (int) ($_POST['id'] ?? 0);
                $newStatus = trim($_POST['status'] ?? '');
                $remark = isset($_POST['remark']) ? trim($_POST['remark']) : null;
                $owned = $welderId ? $requestModel->getByIdAndWelder($id, $welderId) : null;
                $allowed = [
                    'Dalam Proses' => ['Ditugaskan'],
                    'Selesai'      => ['Dalam Proses'],
                ];

                if ($owned && isset($allowed[$newStatus]) && in_array($owned['status'], $allowed[$newStatus], true)) {
                    $resultPhoto = null;
                    if ($newStatus === 'Selesai' && !empty($_FILES['result_photo']['name'])) {
                        $uploadErr = null;
                        $resultPhoto = Security::storeImage($_FILES['result_photo'], 'uploads/results', $uploadErr);
                        if ($resultPhoto === null) {
                            $this->setFlash($uploadErr ?: 'Gagal mengunggah foto hasil pengerjaan.', 'danger');
                            $this->redirect('welder');
                        }
                    }

                    $remarkToSave = ($remark !== null && $remark !== '') ? $remark : null;
                    $updated = $requestModel->updateStatus($id, $newStatus, $_SESSION['knrp'], $remarkToSave);
                    if ($updated && $resultPhoto !== null) {
                        $requestModel->updateResultPhoto($id, $resultPhoto);
                    } elseif (!$updated && $resultPhoto !== null) {
                        Security::deleteFile($resultPhoto);
                    }

                    Notif::notifyStatusTransition($owned, $newStatus, $_SESSION['knrp'], $welderId);
                    AuditLog::statusChange('fabrication_request', $id, $owned['status'], $newStatus);
                    $this->setFlash("Status pekerjaan berhasil diubah menjadi \"$newStatus\" (" . Security::formatDateTime(Security::nowDateTime(), '-', true) . ').', 'success');
                } else {
                    $this->setFlash('Status pekerjaan tidak valid atau tidak dapat diubah.', 'danger');
                }
                $this->redirect('welder');
            } elseif ($postAction === 'upload_result_photo') {
                $id = (int) ($_POST['id'] ?? 0);
                $owned = $welderId ? $requestModel->getByIdAndWelder($id, $welderId) : null;
                if (!$owned || !in_array($owned['status'] ?? '', ['Dalam Proses', 'Selesai'], true)) {
                    $this->setFlash('Tugas tidak ditemukan atau belum dalam tahap pengerjaan.', 'danger');
                    $this->redirect('welder');
                }

                $newResultPhoto = null;
                if (!empty($_FILES['result_photo']['name'])) {
                    $uploadErr = null;
                    $newResultPhoto = Security::storeImage($_FILES['result_photo'], 'uploads/results', $uploadErr);
                    if ($newResultPhoto === null) {
                        $this->setFlash($uploadErr ?: 'Gagal mengunggah foto hasil pengerjaan.', 'danger');
                        $this->redirect('welder');
                    }
                }
                $removeResultPhoto = !empty($_POST['remove_result_photo']);
                if ($newResultPhoto === null && !$removeResultPhoto) {
                    $this->setFlash('Pilih foto hasil pengerjaan untuk diunggah atau centang hapus foto.', 'warning');
                    $this->redirect('welder');
                }

                if ($requestModel->updatePhotos($id, [
                    'result_photo'        => $newResultPhoto,
                    'remove_result_photo' => $removeResultPhoto,
                ])) {
                    AuditLog::update('fabrication_request', $id, ['result_photo' => $owned['result_photo'] ?? null], [
                        'result_photo' => $newResultPhoto ?? null,
                        'updated_at'   => Security::nowDateTime(),
                    ]);
                    $this->setFlash('Foto hasil pengerjaan berhasil diperbarui (' . Security::formatDateTime(Security::nowDateTime(), '-', true) . ').', 'success');
                } else {
                    if ($newResultPhoto !== null) {
                        Security::deleteFile($newResultPhoto);
                    }
                    $this->setFlash('Gagal memperbarui foto hasil pengerjaan.', 'danger');
                }
                $this->redirect('welder');
            }
        }

        $data['welder'] = $welder;
        $data['requests'] = $welderId ? $requestModel->getRequestsByWelder($welderId) : [];

        $headerData = array_merge($data, ['page_title' => 'Dashboard Welder']);
        $this->view('templates/header', $headerData);
        $this->view('templates/sidebar', $headerData);
        $this->view('dashboard/welder', $data);
        $this->view('templates/footer');
    }
}
