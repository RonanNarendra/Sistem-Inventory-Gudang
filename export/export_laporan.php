<?php
require '../vendor/autoload.php';
include '../config/koneksi.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Membuat file Excel
$spreadsheet = new Spreadsheet();

// ========== STYLE GLOBAL =============
$headerStyle = [
    'font' => ['bold' => true],
    'alignment' => ['horizontal' => 'center'],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'D9D9D9']
    ],
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ]
];

$borderAll = [
    'borders' => [
        'allBorders' => ['borderStyle' => Border::BORDER_THIN]
    ]
];

// =======================================================
// SHEET 1 – DATA BARANG
// =======================================================
$sheet1 = $spreadsheet->setActiveSheetIndex(0);
$sheet1->setTitle("Data Barang");

// Header Baru
$sheet1->fromArray(
    ['ID', 'Nama Barang', 'Merk', 'Kategori', 'Jumlah', 'Tanggal Masuk', 'Lokasi Disimpan', 'Pihak Penyedia', 'Dokumen Pendukung'],
    NULL,
    'A1'
);
$sheet1->getStyle('A1:I1')->applyFromArray($headerStyle);

// Data
$q1 = mysqli_query($koneksi, "SELECT * FROM tb_barang ORDER BY nama_barang ASC");
$row = 2;
while ($b = mysqli_fetch_assoc($q1)) {
    $sheet1->fromArray(
        [
            $b['id_barang'],
            $b['nama_barang'],
            $b['merk'],
            $b['kategori'],
            $b['jumlah'],
            $b['tanggal_masuk'],
            $b['lokasi_disimpan'],
            $b['pihak_penyedia'],
            $b['dokumen_penerimaan'] ?: 'Tidak ada'
        ],
        NULL,
        "A{$row}"
    );
    $row++;
}

// Styling + Auto Width
$sheet1->getStyle("A1:I" . ($row - 1))->applyFromArray($borderAll);
foreach (range('A', 'I') as $col) $sheet1->getColumnDimension($col)->setAutoSize(true);


// =======================================================
// SHEET 2 – PEMINJAMAN
// =======================================================
$spreadsheet->createSheet();
$sheet2 = $spreadsheet->setActiveSheetIndex(1);
$sheet2->setTitle("Peminjaman");

$sheet2->fromArray(['ID', 'Nama Barang', 'Unit Kerja', 'Jumlah', 'Tanggal Pinjam', 'Status'], NULL, 'A1');
$sheet2->getStyle('A1:F1')->applyFromArray($headerStyle);

// Data
$q2 = mysqli_query($koneksi, "
    SELECT p.*, b.nama_barang 
    FROM tb_peminjaman p
    LEFT JOIN tb_barang b ON p.id_barang = b.id_barang
    ORDER BY p.tanggal_pinjam DESC
");

$row = 2;
while ($p = mysqli_fetch_assoc($q2)) {
    $sheet2->fromArray(
        [
            $p['id_peminjaman'],
            $p['nama_barang'],
            $p['unit_kerja'],
            $p['jumlah_pinjam'],
            $p['tanggal_pinjam'],
            $p['status']
        ],
        NULL,
        "A{$row}"
    );

    // === Warna status ===
    if ($p['status'] == 'Dipinjam') {
        $sheet2->getStyle("F{$row}")->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB("FFF200"); // kuning
    } else {
        $sheet2->getStyle("F{$row}")->getFill()->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB("92D050"); // hijau
    }

    $row++;
}

$sheet2->getStyle("A1:F" . ($row - 1))->applyFromArray($borderAll);

foreach (range('A', 'F') as $col) $sheet2->getColumnDimension($col)->setAutoSize(true);

// =======================================================
// SHEET 3 – PENGEMBALIAN
// =======================================================
$spreadsheet->createSheet();
$sheet3 = $spreadsheet->setActiveSheetIndex(2);
$sheet3->setTitle("Pengembalian");

$sheet3->fromArray(
    ['No', 'Nama Barang', 'Merk', 'Unit Kerja', 'Jumlah', 'Tanggal Pinjam', 'Tanggal Kembali'],
    NULL,
    'A1'
);
$sheet3->getStyle('A1:G1')->applyFromArray($headerStyle);

$q3 = mysqli_query($koneksi, "
    SELECT 
        b.nama_barang,
        b.merk,
        p.unit_kerja,
        p.jumlah_pinjam,
        p.tanggal_pinjam,
        k.tanggal_kembali
    FROM tb_pengembalian k
    JOIN tb_peminjaman p ON k.id_peminjaman = p.id_peminjaman
    JOIN tb_barang b ON p.id_barang = b.id_barang
    ORDER BY k.id_pengembalian DESC
");

$row = 2;
$no = 1;

while ($k = mysqli_fetch_assoc($q3)) {
    $sheet3->fromArray(
        [
            $no++,
            $k['nama_barang'],
            $k['merk'],
            $k['unit_kerja'],
            $k['jumlah_pinjam'],
            $k['tanggal_pinjam'],
            $k['tanggal_kembali']
        ],
        NULL,
        "A{$row}"
    );
    $row++;
}

$sheet3->getStyle("A1:G" . ($row - 1))->applyFromArray($borderAll);
foreach (range('A', 'G') as $col) $sheet3->getColumnDimension($col)->setAutoSize(true);

// =======================================================
// SHEET 4 – DISTRIBUSI
// =======================================================
$spreadsheet->createSheet();
$sheet4 = $spreadsheet->setActiveSheetIndex(3);
$sheet4->setTitle("Distribusi");

$sheet4->fromArray(
    ['ID', 'Nama Barang', 'Unit Kerja', 'Jumlah', 'Tanggal Distribusi'],
    NULL,
    'A1'
);
$sheet4->getStyle('A1:E1')->applyFromArray($headerStyle);

$q4 = mysqli_query($koneksi, "
    SELECT d.*, b.nama_barang
    FROM tb_distribusi d
    LEFT JOIN tb_barang b ON d.id_barang = b.id_barang
    ORDER BY d.tanggal_distribusi DESC
");

$row = 2;
while ($d = mysqli_fetch_assoc($q4)) {
    $sheet4->fromArray(
        [
            $d['id_distribusi'],
            $d['nama_barang'],
            $d['unit_kerja_tujuan'],
            $d['jumlah_distribusi'],
            $d['tanggal_distribusi']
        ],
        NULL,
        "A{$row}"
    );
    $row++;
}

$sheet4->getStyle("A1:E" . ($row - 1))->applyFromArray($borderAll);
foreach (range('A', 'E') as $col) $sheet4->getColumnDimension($col)->setAutoSize(true);

// =======================================================
// OUTPUT FILE
// =======================================================
$spreadsheet->setActiveSheetIndex(0);

if (ob_get_length()) ob_end_clean();

$filename = "Laporan_Sarpras_" . date('Ymd_His') . ".xlsx";
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save("php://output");
exit;
