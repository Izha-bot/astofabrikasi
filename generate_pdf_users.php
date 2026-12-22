<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true || ($_SESSION['role'] ?? '') !== 'user') {
    http_response_code(403);
    die('Akses ditolak.');
}

function get_base64_image(string $path): string
{
    if ($path !== '' && is_file($path) && is_readable($path)) {
        $type = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        $mime = $type === 'jpg' ? 'jpeg' : $type;
        $data = file_get_contents($path);
        if ($data !== false) {
            return 'data:image/' . $mime . ';base64,' . base64_encode($data);
        }
    }
    return '';
}

$requestId = (int) ($_GET['id'] ?? 0);
$knrp_value = $_SESSION['knrp'] ?? '';

if ($requestId <= 0) {
    http_response_code(400);
    die('ID permintaan tidak valid.');
}

Security::ensureRequestImageColumns($conn);
Security::ensureRequestTimestampColumns($conn);

$sql = "SELECT
            fr.id,
            fr.month,
            fr.description,
            fr.qty,
            fr.keperluan,
            fr.lokasi,
            fr.remark,
            fr.welder_id,
            fr.created_at,
            fr.updated_at,
            fr.status_updated_at,
            fr.verified_at,
            fr.assigned_at,
            fr.started_at,
            fr.completed_at,
            fr.close_date,
            fr.status,
            fr.request_by_knrp,
            fr.photo,
            fr.result_photo,
            w.nama AS welder_nama,
            u.nama AS user_nama,
            u_app.nama AS admin_approve_by_nama
        FROM fabrication_request AS fr
        LEFT JOIN welders AS w ON fr.welder_id = w.id
        LEFT JOIN users AS u ON fr.request_by_knrp = u.knrp
        LEFT JOIN users AS u_app ON fr.approve_by = u_app.knrp
        WHERE fr.id = ? AND fr.request_by_knrp = ?";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param('is', $requestId, $knrp_value);
    $stmt->execute();
    $result = $stmt->get_result();
    $request = $result->fetch_assoc();
    $stmt->close();
} else {
    error_log('Asto Fabrikasi PDF user query preparation failed: ' . $conn->error);
    http_response_code(500);
    die('Laporan tidak dapat dibuat saat ini.');
}

if (!$request) {
    http_response_code(404);
    die('Data permintaan tidak ditemukan.');
}

$logoPath = is_file(__DIR__ . '/assets/img/logo.png') ? __DIR__ . '/assets/img/logo.png' : '';
$logoBase64 = $logoPath ? get_base64_image($logoPath) : '';
$logoHtml = $logoBase64 !== '' ? '<img src="' . $logoBase64 . '" alt="Logo KPP Mining" style="height:46px; margin-bottom:6px;">' : '';

$resolveBase64 = static function (?string $relPath): string {
    if (empty($relPath)) {
        return '';
    }
    $cleanPath = ltrim(str_replace(['..', '\\'], ['', '/'], $relPath), '/');
    $fullPhotoPath = realpath(__DIR__ . '/' . $cleanPath);
    $rootReal = realpath(__DIR__);
    if ($fullPhotoPath && $rootReal && str_starts_with($fullPhotoPath, $rootReal)) {
        return get_base64_image($fullPhotoPath);
    }
    return '';
};

$photoBase64 = $resolveBase64($request['photo'] ?? null);
$resultPhotoBase64 = $resolveBase64($request['result_photo'] ?? null);

$document_number = htmlspecialchars((string) $request['id']) . ' / ASTO / ' . htmlspecialchars((string) $request['month']) . ' / ' . date('Y', strtotime($request['created_at']));
$approved_by_info = htmlspecialchars((string) ($request['admin_approve_by_nama'] ?? 'Belum Disetujui'));
$remark_text = nl2br(htmlspecialchars((string) ($request['remark'] ?: '-')));
$user_name = htmlspecialchars((string) ($request['user_nama'] ?? '-'));
$description_text = nl2br(htmlspecialchars((string) $request['description']));
$qty_text = htmlspecialchars((string) $request['qty']);
$keperluan_text = htmlspecialchars((string) $request['keperluan']);
$lokasi_text = htmlspecialchars((string) ($request['lokasi'] ?? '-'));
$welder_name_text = htmlspecialchars((string) ($request['welder_nama'] ?? 'Belum Ditentukan'));
$created_at_text = Security::formatDateTime($request['created_at'] ?? null, '-', true);
$updated_at_text = Security::formatDateTime($request['updated_at'] ?? ($request['created_at'] ?? null), '-', true);
$status_updated_at_text = Security::formatDateTime($request['status_updated_at'] ?? ($request['updated_at'] ?? ($request['created_at'] ?? null)), '-', true);
$verified_at_text = Security::formatDateTime($request['verified_at'] ?? null, '-', true);
$assigned_at_text = Security::formatDateTime($request['assigned_at'] ?? null, '-', true);
$started_at_text = Security::formatDateTime($request['started_at'] ?? null, '-', true);
$completed_at_text = Security::formatDateTime($request['completed_at'] ?? null, '-', true);
$close_date_text = Security::formatDateTime($request['close_date'] ?? null, '-', true);
$status_text = htmlspecialchars((string) $request['status']);
$now = date('d/m/Y H:i:s');

$photoBlocks = [];
if ($photoBase64 !== '') {
    $photoBlocks[] = '<div class="photo-box"><h4>Foto Request</h4><img src="' . $photoBase64 . '" alt="Foto Request" /></div>';
}
if ($resultPhotoBase64 !== '') {
    $photoBlocks[] = '<div class="photo-box"><h4>Foto Hasil Pengerjaan</h4><img src="' . $resultPhotoBase64 . '" alt="Foto Hasil Pengerjaan" /></div>';
}
$photoSection = !empty($photoBlocks)
    ? '<div class="photo-section">' . implode('', $photoBlocks) . '</div>'
    : '';

$html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Fabrication Request ASTO</title>
    <style>
        @page { margin: 36px; }
        body { font-family: "Helvetica", "Arial", sans-serif; font-size: 12px; line-height: 1.5; color: #0f172a; }
        .container { width: 100%; margin: auto; }
        .header { text-align: center; border-bottom: 2px solid #059669; padding-bottom: 12px; margin-bottom: 20px; }
        .header h1 { margin: 4px 0 0; font-size: 18px; color: #0f172a; }
        .header p { margin: 4px 0 0; font-size: 12px; color: #475569; }
        .info-table { width: 100%; border-collapse: collapse; margin-top: 16px; margin-bottom: 16px; }
        .info-table th, .info-table td { border: 1px solid #cbd5e1; padding: 9px 12px; text-align: left; vertical-align: top; }
        .info-table th { background-color: #f1f5f9; font-weight: bold; width: 30%; color: #334155; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; padding: 10px 0; font-size: 10px; color: #64748b; }
        .signature-box { margin-top: 32px; text-align: right; }
        .photo-section { margin-top: 16px; text-align: center; }
        .photo-box { display: inline-block; width: 46%; vertical-align: top; margin: 0 1.5%; }
        .photo-section img { max-width: 100%; max-height: 210px; height: auto; border: 1px solid #cbd5e1; padding: 4px; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            {$logoHtml}
            <h1>Fabrication Request ASTO</h1>
            <p><strong>No. FR:</strong> {$document_number}</p>
        </div>

        <table class="info-table">
            <tr><th>Dibuat Oleh</th><td>{$user_name}</td></tr>
            <tr><th>Deskripsi</th><td>{$description_text}</td></tr>
            <tr><th>Quantity</th><td>{$qty_text}</td></tr>
            <tr><th>Keperluan</th><td>{$keperluan_text}</td></tr>
            <tr><th>Lokasi</th><td>{$lokasi_text}</td></tr>
            <tr><th>Welder</th><td>{$welder_name_text}</td></tr>
            <tr><th>Remark</th><td>{$remark_text}</td></tr>
            <tr><th>Status</th><td>{$status_text}</td></tr>
            <tr><th>Waktu Dibuat</th><td>{$created_at_text}</td></tr>
            <tr><th>Terakhir Diperbarui</th><td>{$updated_at_text}</td></tr>
            <tr><th>Update Status Terakhir</th><td>{$status_updated_at_text}</td></tr>
            <tr><th>Waktu Diverifikasi</th><td>{$verified_at_text}</td></tr>
            <tr><th>Waktu Ditugaskan</th><td>{$assigned_at_text}</td></tr>
            <tr><th>Waktu Mulai Pengerjaan</th><td>{$started_at_text}</td></tr>
            <tr><th>Waktu Selesai</th><td>{$completed_at_text}</td></tr>
            <tr><th>Waktu Ditutup</th><td>{$close_date_text}</td></tr>
        </table>

        {$photoSection}

        <div class="signature-box">
            <p>Disetujui Oleh,</p>
            <br><br>
            <p><strong>{$approved_by_info}</strong></p>
        </div>
    </div>

    <div class="footer">
        Laporan ini dibuat secara otomatis oleh sistem ASTOFABRIKASI pada {$now} WIB.
    </div>
</body>
</html>
HTML;

$options = new Options();
$options->set('defaultFont', 'Helvetica');
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', false);
$dompdf = new Dompdf($options);

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = 'Laporan_Fabrikasi_' . (int) $request['id'] . '_' . date('Y-m-d') . '.pdf';
$dompdf->stream($filename, ['Attachment' => false]);
exit();
