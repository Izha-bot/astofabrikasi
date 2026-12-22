<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit();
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

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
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
            fr.created_at,
            fr.updated_at,
            fr.status_updated_at,
            fr.verified_at,
            fr.assigned_at,
            fr.started_at,
            fr.completed_at,
            fr.close_date,
            fr.status,
            fr.approve_by,
            fr.photo,
            fr.result_photo,
            u.nama AS user_nama,
            w.nama AS welder_nama,
            u_app.nama AS admin_approve_by_nama
        FROM fabrication_request AS fr
        LEFT JOIN users AS u ON fr.request_by_knrp = u.knrp
        LEFT JOIN welders AS w ON fr.welder_id = w.id
        LEFT JOIN users AS u_app ON fr.approve_by = u_app.knrp
        WHERE fr.id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$request = $result->fetch_assoc();
$stmt->close();

if (!$request) {
    http_response_code(404);
    die('Data permintaan tidak ditemukan.');
}

$logoPath = is_file(__DIR__ . '/assets/img/logo.png') ? __DIR__ . '/assets/img/logo.png' : '';
$logoBase64 = $logoPath ? get_base64_image($logoPath) : '';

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
$user_name = htmlspecialchars((string) ($request['user_nama'] ?? '-'));
$description_text = nl2br(htmlspecialchars((string) $request['description']));
$qty_text = htmlspecialchars((string) $request['qty']);
$keperluan_text = htmlspecialchars((string) $request['keperluan']);
$lokasi_text = htmlspecialchars((string) ($request['lokasi'] ?? '-'));
$welder_name_text = htmlspecialchars((string) ($request['welder_nama'] ?? 'Belum Ditentukan'));
$remark_text = nl2br(htmlspecialchars((string) ($request['remark'] ?: '-')));
$status_text = htmlspecialchars((string) $request['status']);
$created_at_text = Security::formatDateTime($request['created_at'] ?? null, '-', true);
$updated_at_text = Security::formatDateTime($request['updated_at'] ?? ($request['created_at'] ?? null), '-', true);
$status_updated_at_text = Security::formatDateTime($request['status_updated_at'] ?? ($request['updated_at'] ?? ($request['created_at'] ?? null)), '-', true);
$verified_at_text = Security::formatDateTime($request['verified_at'] ?? null, '-', true);
$assigned_at_text = Security::formatDateTime($request['assigned_at'] ?? null, '-', true);
$started_at_text = Security::formatDateTime($request['started_at'] ?? null, '-', true);
$completed_at_text = Security::formatDateTime($request['completed_at'] ?? null, '-', true);
$close_date_text = Security::formatDateTime($request['close_date'] ?? null, '-', true);
$approved_by_info = htmlspecialchars((string) ($request['admin_approve_by_nama'] ?? 'Belum Disetujui'));
$now = date('d/m/Y H:i:s');

$logoHtml = $logoBase64 !== '' ? '<img src="' . $logoBase64 . '" alt="Logo KPP Mining" style="height:46px; margin-bottom:6px;">' : '';
$photoBlocks = [];
if ($photoBase64 !== '') {
    $photoBlocks[] = '<div class="image-box"><h3>Foto Request</h3><img src="' . $photoBase64 . '" alt="Foto Request"></div>';
}
if ($resultPhotoBase64 !== '') {
    $photoBlocks[] = '<div class="image-box"><h3>Foto Hasil Pengerjaan</h3><img src="' . $resultPhotoBase64 . '" alt="Foto Hasil Pengerjaan"></div>';
}
$photoHtml = !empty($photoBlocks)
    ? '<div class="image-container">' . implode('', $photoBlocks) . '</div>'
    : '';

$html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Permintaan Fabrikasi</title>
    <style>
        @page { margin: 36px; }
        body { font-family: "Helvetica", "Arial", sans-serif; font-size: 12px; line-height: 1.5; color: #0f172a; }
        .container { width: 100%; margin: auto; }
        .header { text-align: center; border-bottom: 2px solid #059669; padding-bottom: 12px; margin-bottom: 20px; }
        .header h1 { margin: 4px 0 0; font-size: 18px; color: #0f172a; }
        .header p { margin: 4px 0 0; font-size: 12px; color: #475569; }
        .info-table { width: 100%; border-collapse: collapse; margin-top: 16px; margin-bottom: 14px; }
        .info-table th, .info-table td { border: 1px solid #cbd5e1; padding: 9px 12px; text-align: left; vertical-align: top; }
        .info-table th { background-color: #f1f5f9; font-weight: bold; width: 30%; color: #334155; }
        .footer { position: fixed; bottom: 0; left: 0; right: 0; text-align: center; padding: 10px 0; font-size: 10px; color: #64748b; }
        .signature-box { margin-top: 32px; text-align: right; }
        .image-container { text-align: center; margin-top: 16px; }
        .image-box { display: inline-block; width: 46%; vertical-align: top; margin: 0 1.5%; }
        .image-container h3 { font-size: 13px; margin-bottom: 8px; color: #334155; }
        .image-container img { max-width: 100%; max-height: 210px; height: auto; border: 1px solid #cbd5e1; padding: 4px; border-radius: 6px; }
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
            <tr><th>Ditugaskan ke Welder</th><td>{$welder_name_text}</td></tr>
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

        {$photoHtml}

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

$filename = 'Laporan_Fabrikasi_ID_' . (int) $request['id'] . '_' . date('Y-m-d') . '.pdf';
$dompdf->stream($filename, ['Attachment' => false]);
exit();
