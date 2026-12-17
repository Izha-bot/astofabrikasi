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

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
            if (!Security::validateRequest()) {
                $this->setFlash('Permintaan tidak valid (CSRF). Silakan muat ulang halaman.', 'danger');
                $this->redirect('welder');
            }

            $id = (int) ($_POST['id'] ?? 0);
            $newStatus = trim($_POST['status'] ?? '');
            $remark = isset($_POST['remark']) ? trim($_POST['remark']) : null;
            $owned = $welderId ? $requestModel->getByIdAndWelder($id, $welderId) : null;
            $allowed = [
                'Dalam Proses' => ['Ditugaskan'],
                'Selesai'      => ['Dalam Proses'],
            ];

            if ($owned && isset($allowed[$newStatus]) && in_array($owned['status'], $allowed[$newStatus], true)) {
                $remarkToSave = ($remark !== null && $remark !== '') ? $remark : null;
                $requestModel->updateStatus($id, $newStatus, $_SESSION['knrp'], $remarkToSave);
                Notif::statusChanged($owned['request_by_knrp'], $id, $newStatus);
                AuditLog::statusChange('fabrication_request', $id, $owned['status'], $newStatus);
                $this->setFlash("Status pekerjaan berhasil diubah menjadi \"$newStatus\".", 'success');
            } else {
                $this->setFlash('Status pekerjaan tidak valid atau tidak dapat diubah.', 'danger');
            }
            $this->redirect('welder');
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
