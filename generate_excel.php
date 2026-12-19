<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

if (ob_get_level()) {
    ob_clean();
}

if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php');
    exit();
}

/**
 * Mencegah formula injection pada sel Excel.
 */
function excel_safe_text($value): string
{
    $str = (string) ($value ?? '');
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        return "'" . $str;
    }
    return $str;
}

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Laporan Fabrikasi');

$sheet->setCellValue('A1', 'LAPORAN DATA FABRIKASI - KPP MINING (ASTO FABRIKASI)');
$sheet->mergeCells('A1:N1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->setCellValue('A2', 'Diekspor pada: ' . date('d-m-Y H:i') . ' WIB');
$sheet->mergeCells('A2:N2');
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$headers = [
    'No',
    'Date Input',
    'Request by',
    'FR Description',
    'FR Detail',
    'Qty',
    'Welder',
    'Remark',
    'Approved By',
    'Status',
    'Date Close',
    'Foto Request',
    'Foto Hasil Pengerjaan',
    'Month',
];

$sheet->fromArray($headers, null, 'A4');

$headerStyle = [
    'font' => [
        'bold'  => true,
        'color' => ['rgb' => 'FFFFFF'],
    ],
    'fill' => [
        'fillType'   => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '059669'],
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color'       => ['rgb' => 'CBD5E1'],
        ],
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical'   => Alignment::VERTICAL_CENTER,
    ],
];

$sheet->getStyle('A4:N4')->applyFromArray($headerStyle);

Security::ensureRequestImageColumns($conn);

$sql = "SELECT
            fr.id,
            fr.month,
            fr.description,
            fr.qty,
            fr.keperluan,
            fr.lokasi,
            fr.photo,
            fr.result_photo,
            fr.welder_id,
            fr.remark,
            fr.created_at,
            fr.status,
            fr.close_date,
            u.nama AS user_nama,
            w.nama AS welder_nama,
            u_app.nama AS admin_approve_by_nama
        FROM fabrication_request AS fr
        LEFT JOIN users AS u ON fr.request_by_knrp = u.knrp
        LEFT JOIN welders AS w ON fr.welder_id = w.id
        LEFT JOIN users AS u_app ON fr.approve_by = u_app.knrp
        ORDER BY fr.created_at DESC, fr.id DESC";

$result = $conn->query($sql);

if (!$result) {
    error_log('Asto Fabrikasi Excel query failed: ' . $conn->error);
    http_response_code(500);
    die('Laporan tidak dapat dibuat saat ini.');
}

$rowNumber = 5;
$no = 1;

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $sheet->setCellValue('A' . $rowNumber, $no++);
        $sheet->setCellValue('B' . $rowNumber, date('d-m-Y H:i', strtotime($row['created_at'])));
        $sheet->setCellValueExplicit('C' . $rowNumber, excel_safe_text($row['user_nama'] ?? '-'), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('D' . $rowNumber, excel_safe_text($row['description']), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('E' . $rowNumber, excel_safe_text($row['keperluan']), DataType::TYPE_STRING);
        $sheet->setCellValue('F' . $rowNumber, (int) $row['qty']);
        $sheet->setCellValueExplicit('G' . $rowNumber, excel_safe_text($row['welder_nama'] ?? 'Belum Ditentukan'), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('H' . $rowNumber, excel_safe_text($row['remark'] ?? '-'), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('I' . $rowNumber, excel_safe_text($row['admin_approve_by_nama'] ?? 'Belum'), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('J' . $rowNumber, excel_safe_text($row['status']), DataType::TYPE_STRING);
        $sheet->setCellValue('K' . $rowNumber, !empty($row['close_date']) ? date('d-m-Y H:i', strtotime($row['close_date'])) : 'Belum Selesai');
        $sheet->setCellValue('L' . $rowNumber, !empty($row['photo']) ? 'Ada Foto' : '-');
        $sheet->setCellValue('M' . $rowNumber, !empty($row['result_photo']) ? 'Ada Foto' : '-');
        $sheet->setCellValueExplicit('N' . $rowNumber, excel_safe_text($row['month']), DataType::TYPE_STRING);
        $rowNumber++;
    }
} else {
    $sheet->setCellValue('A5', 'Tidak ada data');
    $sheet->mergeCells('A5:N5');
    $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $rowNumber = 6;
}

foreach (range('A', 'N') as $column) {
    $sheet->getColumnDimension($column)->setAutoSize(true);
}

$dataStyle = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color'       => ['rgb' => 'CBD5E1'],
        ],
    ],
    'alignment' => [
        'vertical' => Alignment::VERTICAL_TOP,
        'wrapText' => true,
    ],
];

$sheet->getStyle('A5:N' . ($rowNumber - 1))->applyFromArray($dataStyle);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="data_fabrikasi_' . date('Y-m-d_His') . '.xlsx"');
header('Cache-Control: max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
