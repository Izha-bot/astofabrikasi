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
            fr.status,
            u.nama AS user_nama,
            w.nama AS welder_nama,
            u_app.nama AS admin_approve_by_nama
        FROM fabrication_request AS fr
        LEFT JOIN users AS u ON fr.request_by_knrp = u.knrp
        LEFT JOIN welders AS w ON fr.welder_id = w.id
        LEFT JOIN users AS u_app ON fr.approve_by = u_app.knrp
        ORDER BY fr.created_at DESC, fr.id DESC";
$result = $conn->query($sql);

$logoPath = is_file(__DIR__ . '/assets/img/logo.png') ? __DIR__ . '/assets/img/logo.png' : '';
$logoBase64 = $logoPath ? get_base64_image($logoPath) : '';
$now = date('d/m/Y H:i:s');
$logoHtml = $logoBase64 !== '' ? '<img src="' . $logoBase64 . '" alt="Logo Perusahaan" class="logo">' : '';

$html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Fabrication Request ASTO</title>
    <style>
        @page { margin: 20px; }
        body { font-family: "Helvetica", "Arial", sans-serif; font-size: 8pt; line-height: 1.5; color: #0f172a; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #059669; padding-bottom: 10px; }
        .logo { height: 42px; margin-bottom: 4px; }
        h1 { margin: 0; padding: 0; font-size: 14pt; color: #0f172a; }
        p { margin: 2px 0; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; vertical-align: top; }
        th { background-color: #059669; color: #ffffff; font-weight: bold; }
        tr:nth-child(even) td { background-color: #f8fafc; }
        .footer { text-align: center; font-size: 7pt; margin-top: 12px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        {$logoHtml}
        <h1>Fabrication Request ASTO</h1>
        <p>Data Per Tanggal: {$now} WIB</p>
    </div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Dokumen</th>
                <th>Request by</th>
                <th>Lokasi</th>
                <th>Deskripsi</th>
                <th>Qty</th>
                <th>Keperluan</th>
                <th>Welder</th>
                <th>Status</th>
                <th>Waktu Dibuat</th>
                <th>Update Status</th>
                <th>Approved By</th>
                <th>Remark</th>
            </tr>
        </thead>
        <tbody>
HTML;

if ($result && $result->num_rows > 0) {
    $no = 1;
    while ($row = $result->fetch_assoc()) {
        $document_number = htmlspecialchars((string) $row['id']) . ' / ASTO / ' . htmlspecialchars((string) $row['month']) . ' / ' . date('Y', strtotime($row['created_at']));
        $remark_text = nl2br(htmlspecialchars((string) ($row['remark'] ?: '-')));
        $created_fmt = Security::formatDateTime($row['created_at'] ?? null, '-', true);
        $status_upd_fmt = Security::formatDateTime($row['status_updated_at'] ?? ($row['updated_at'] ?? ($row['created_at'] ?? null)), '-', true);
        $html .= '<tr>
            <td>' . $no++ . '</td>
            <td>' . $document_number . '</td>
            <td>' . htmlspecialchars((string) ($row['user_nama'] ?? '-')) . '</td>
            <td>' . htmlspecialchars((string) ($row['lokasi'] ?? '-')) . '</td>
            <td>' . nl2br(htmlspecialchars((string) $row['description'])) . '</td>
            <td>' . htmlspecialchars((string) $row['qty']) . '</td>
            <td>' . htmlspecialchars((string) $row['keperluan']) . '</td>
            <td>' . htmlspecialchars((string) ($row['welder_nama'] ?? 'Belum Ditentukan')) . '</td>
            <td>' . htmlspecialchars((string) $row['status']) . '</td>
            <td>' . $created_fmt . '</td>
            <td>' . $status_upd_fmt . '</td>
            <td>' . htmlspecialchars((string) ($row['admin_approve_by_nama'] ?? 'Belum Disetujui')) . '</td>
            <td>' . $remark_text . '</td>
        </tr>';
    }
} else {
    $html .= '<tr><td colspan="13" style="text-align:center;">Belum ada data permintaan fabrikasi.</td></tr>';
}

$html .= <<<HTML
        </tbody>
    </table>
    <div class="footer">
        <p>Laporan ini dibuat secara otomatis oleh sistem ASTOFABRIKASI.</p>
    </div>
</body>
</html>
HTML;

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', false);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

$filename = 'Laporan_Fabrikasi_Semua_' . date('Y-m-d') . '.pdf';
$dompdf->stream($filename, ['Attachment' => false]);
exit();
