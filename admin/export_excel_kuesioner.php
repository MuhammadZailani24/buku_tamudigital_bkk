<?php
// admin/export_excel_kuesioner.php
session_start();
if (!isset($_SESSION['admin_username'])) { header("Location: login.php"); exit; }

date_default_timezone_set('Asia/Makassar');
require_once '../config/database.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$is_superadmin = ($_SESSION['admin_role'] === 'super_admin');
$admin_wilker  = $_SESSION['admin_wilker'];

$filter_wilker = $is_superadmin ? bkk_wilker($_GET['wilker'] ?? '') : $admin_wilker;
$filter_bulan  = isset($_GET['bulan']) ? trim($_GET['bulan']) : '';
$filter_tahun  = isset($_GET['tahun']) ? trim($_GET['tahun']) : '';

$kondisi_resp = ["1=1"];
$kondisi_join = ["1=1"];

if ($filter_wilker !== '') {
    $w_esc = $conn->real_escape_string($filter_wilker);
    $kondisi_resp[] = "wilker = '$w_esc'";
    $kondisi_join[] = "r.wilker = '$w_esc'";
}
if ($filter_bulan !== '') {
    $b_int = (int)$filter_bulan;
    $kondisi_resp[] = "MONTH(waktu_isi) = $b_int";
    $kondisi_join[] = "MONTH(r.waktu_isi) = $b_int";
}
if ($filter_tahun !== '') {
    $t_int = (int)$filter_tahun;
    $kondisi_resp[] = "YEAR(waktu_isi) = $t_int";
    $kondisi_join[] = "YEAR(r.waktu_isi) = $t_int";
}

$where_resp = implode(" AND ", $kondisi_resp);
$where_join = implode(" AND ", $kondisi_join);

$bln_nama = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
$label_wilker  = ($filter_wilker !== '') ? $filter_wilker : 'Semua Wilayah Kerja';
$label_periode = 'Semua Data Survei';
if ($filter_bulan !== '' && $filter_tahun !== '') {
    $label_periode = 'Bulan ' . $bln_nama[(int)$filter_bulan] . ' ' . $filter_tahun;
} elseif ($filter_bulan !== '') {
    $label_periode = 'Bulan ' . $bln_nama[(int)$filter_bulan];
} elseif ($filter_tahun !== '') {
    $label_periode = 'Tahun ' . $filter_tahun;
}
$periode_lengkap = $label_periode . ' | Wilker: ' . $label_wilker;

// Total Responden
$q_total_resp = $conn->query("SELECT COUNT(*) AS total FROM kuesioner_responden WHERE $where_resp");
$total_responden = $q_total_resp ? (int)$q_total_resp->fetch_assoc()['total'] : 0;

// 9 Unsur Pelayanan
$daftar_unsur = [
    'U1' => 'Persyaratan',
    'U2' => 'Prosedur',
    'U3' => 'Waktu pelayanan',
    'U4' => 'Biaya/tarif',
    'U5' => 'Produk layanan',
    'U6' => 'Kompetensi pelaksana',
    'U7' => 'Perilaku pelaksana',
    'U8' => 'Penanganan Pengaduan, Saran dan Masukan',
    'U9' => 'Sarana dan Prasarana'
];

$nrr_per_unsur = [];
foreach ($daftar_unsur as $kode => $nama_u) {
    $nrr_per_unsur[$kode] = 0.0;
}

if ($total_responden > 0) {
    $sql_nrr = "SELECT unsur, AVG(rata_resp) AS nrr
                FROM (
                    SELECT j.id_responden, j.unsur, AVG(j.skor) AS rata_resp
                    FROM kuesioner_jawaban j
                    JOIN kuesioner_responden r ON j.id_responden = r.id_responden
                    WHERE j.kategori_survei = 'pelayanan' AND ($where_join)
                    GROUP BY j.id_responden, j.unsur
                ) sub
                GROUP BY unsur";
    $res_nrr = $conn->query($sql_nrr);
    if ($res_nrr) {
        while ($row = $res_nrr->fetch_assoc()) {
            if (isset($nrr_per_unsur[$row['unsur']])) {
                $nrr_per_unsur[$row['unsur']] = (float)$row['nrr'];
            }
        }
    }
}

$unsur_terisi = 0;
foreach ($nrr_per_unsur as $val) {
    if ($val > 0) $unsur_terisi++;
}
$bobot_penimbang = ($unsur_terisi > 0) ? (1 / $unsur_terisi) : (1 / 9);

$total_nrr_tertimbang = 0.0;
$nrr_tertimbang_map = [];
foreach ($daftar_unsur as $kode => $nama_u) {
    $tertimbang = $nrr_per_unsur[$kode] * $bobot_penimbang;
    $nrr_tertimbang_map[$kode] = $tertimbang;
    $total_nrr_tertimbang += $tertimbang;
}
$ikm_unit = $total_nrr_tertimbang * 25;

if ($total_responden === 0) {
    $mutu_label = 'Belum Ada Data';
} elseif ($ikm_unit >= 88.31) {
    $mutu_label = 'A (Sangat Baik)';
} elseif ($ikm_unit >= 76.61) {
    $mutu_label = 'B (Baik)';
} elseif ($ikm_unit >= 65.00) {
    $mutu_label = 'C (Kurang Baik)';
} else {
    $mutu_label = 'D (Tidak Baik)';
}

// IPK
$ipk_skala_6   = 0.0;
$ipk_skala_4   = 0.0;
$ipk_skala_100 = 0.0;
$rincian_ipk   = [];

$q_ipk_list = $conn->query("SELECT p.id_pertanyaan, p.pertanyaan, COALESCE(AVG(j.skor), 0) AS rata_skor
                            FROM kuesioner_pertanyaan p
                            LEFT JOIN (
                                SELECT j.id_pertanyaan, j.skor
                                FROM kuesioner_jawaban j
                                JOIN kuesioner_responden r ON j.id_responden = r.id_responden
                                WHERE j.kategori_survei = 'korupsi' AND ($where_join)
                            ) j ON p.id_pertanyaan = j.id_pertanyaan
                            WHERE p.kategori_survei = 'korupsi' AND p.is_active = 1
                            GROUP BY p.id_pertanyaan, p.pertanyaan
                            ORDER BY p.urutan ASC, p.id_pertanyaan ASC");
if ($q_ipk_list) {
    while ($row_i = $q_ipk_list->fetch_assoc()) {
        $rincian_ipk[] = $row_i;
    }
}

if ($total_responden > 0) {
    $sql_ipk = "SELECT AVG(rata_resp) AS avg_ipk
                FROM (
                    SELECT j.id_responden, AVG(j.skor) AS rata_resp
                    FROM kuesioner_jawaban j
                    JOIN kuesioner_responden r ON j.id_responden = r.id_responden
                    WHERE j.kategori_survei = 'korupsi' AND ($where_join)
                    GROUP BY j.id_responden
                ) sub";
    $res_ipk = $conn->query($sql_ipk);
    if ($res_ipk && $row_ipk = $res_ipk->fetch_assoc()) {
        $ipk_skala_6   = (float)$row_ipk['avg_ipk'];
        $ipk_skala_4   = ($ipk_skala_6 / 6) * 4;
        $ipk_skala_100 = ($ipk_skala_6 / 6) * 100;
    }
}

$list_responden = $conn->query("SELECT * FROM kuesioner_responden WHERE $where_resp ORDER BY waktu_isi ASC");

// Format Tanggal & Nama File
$bulan_indo = array('01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember');
$tanggal_cetak = date('d') . ' ' . $bulan_indo[date('m')] . ' ' . date('Y');
$nama_hari_indo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$hari_ini = $nama_hari_indo[date('w')];
$timestamp_custom = $hari_ini . '_' . date('d-m-Y_H-i-s');
$nama_file = "Rekap_IKM_IPK_Responden_" . $timestamp_custom . ".xlsx";

// Helper Kop Surat & Tanda Tangan agar sama persis dengan export_excel.php
function terapkanKopSurat($sheet, $lastCol, $judulLaporan, $subJudul) {
    $sheet->mergeCells("A1:{$lastCol}1");
    $sheet->mergeCells("A2:{$lastCol}2");
    $sheet->mergeCells("A3:{$lastCol}3");
    $sheet->mergeCells("A4:{$lastCol}4");

    $sheet->setCellValue('A1', 'KEMENTERIAN KESEHATAN REPUBLIK INDONESIA');
    $sheet->setCellValue('A2', 'BALAI KEKARANTINAAN KESEHATAN KELAS I BANJARMASIN');
    $sheet->setCellValue('A3', 'Jl. Belitung Darat No.118A, Belitung Selatan, Kec. Banjarmasin Barat, Kalimantan Selatan');
    $sheet->setCellValue('A4', 'Telepon: (0511) 3353948 | Email: balaikarkesbanjarmasin@kemkes.go.id');

    $styleKop = [
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'font'      => ['name' => 'Times New Roman']
    ];
    $sheet->getStyle("A1:{$lastCol}4")->applyFromArray($styleKop);
    $sheet->getStyle('A1')->getFont()->setSize(13);
    $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle("A3:{$lastCol}4")->getFont()->setSize(11);
    $sheet->getStyle("A4:{$lastCol}4")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_DOUBLE);

    $sheet->getRowDimension(1)->setRowHeight(20);
    $sheet->getRowDimension(2)->setRowHeight(25);
    $sheet->getRowDimension(3)->setRowHeight(15);
    $sheet->getRowDimension(4)->setRowHeight(25);

    if (file_exists('../assets/images/logo_bkk.webp')) {
        $logoKiri = new Drawing();
        $logoKiri->setName('Logo Kemenkes');
        $logoKiri->setPath('../assets/images/logo_bkk.webp');
        $logoKiri->setCoordinates('A1');
        $logoKiri->setHeight(70);
        $logoKiri->setOffsetX(15);
        $logoKiri->setOffsetY(8);
        $logoKiri->setWorksheet($sheet);
    }
    if (file_exists('../assets/images/karantina.webp')) {
        $logoKanan = new Drawing();
        $logoKanan->setName('Logo Karantina');
        $logoKanan->setPath('../assets/images/karantina.webp');
        $logoKanan->setCoordinates($lastCol . '1');
        $logoKanan->setHeight(75);
        $logoKanan->setOffsetX(15);
        $logoKanan->setOffsetY(5);
        $logoKanan->setWorksheet($sheet);
    }

    $sheet->mergeCells("A6:{$lastCol}6");
    $sheet->setCellValue('A6', $judulLaporan);
    $sheet->getStyle('A6')->getFont()->setBold(true)->setSize(12)->setUnderline(true);
    $sheet->getStyle('A6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $sheet->mergeCells("A7:{$lastCol}7");
    $sheet->setCellValue('A7', $subJudul);
    $sheet->getStyle('A7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

function terapkanTandaTangan($sheet, $startCol, $endCol, $row, $tanggal_cetak) {
    $sheet->mergeCells("{$startCol}{$row}:{$endCol}{$row}");
    $sheet->setCellValue("{$startCol}{$row}", 'Banjarmasin, ' . $tanggal_cetak);
    $sheet->getStyle("{$startCol}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("{$startCol}{$row}")->getFont()->setName('Times New Roman')->setSize(11);

    $row++;
    $sheet->mergeCells("{$startCol}{$row}:{$endCol}{$row}");
    $sheet->setCellValue("{$startCol}{$row}", 'PPID BKK Kelas I Banjarmasin');
    $sheet->getStyle("{$startCol}{$row}")->getFont()->setBold(true)->setName('Times New Roman')->setSize(11);
    $sheet->getStyle("{$startCol}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $row += 4;
    $sheet->mergeCells("{$startCol}{$row}:{$endCol}{$row}");
    $sheet->setCellValue("{$startCol}{$row}", 'Tim Pelayanan Informasi Publik');
    $sheet->getStyle("{$startCol}{$row}")->getFont()->setBold(true)->setUnderline(true)->setName('Times New Roman')->setSize(11);
    $sheet->getStyle("{$startCol}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
}

$headerStyle = [
    'font'      => ['bold' => true, 'name' => 'Arial', 'size' => 11],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
    'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2EFDA']]
];

$spreadsheet = new Spreadsheet();

// =========================================================================
// SHEET 1: HASIL INDEKS KEPUASAN MASYARAKAT (IKM)
// =========================================================================
$sheet1 = $spreadsheet->getActiveSheet();
$sheet1->setTitle('Hasil IKM');

$sheet1->getColumnDimension('A')->setWidth(10);
$sheet1->getColumnDimension('B')->setWidth(46);
$sheet1->getColumnDimension('C')->setWidth(24);
$sheet1->getColumnDimension('D')->setWidth(28);

terapkanKopSurat(
    $sheet1,
    'D',
    'LAPORAN HASIL INDEKS KEPUASAN MASYARAKAT (IKM)',
    'Periode: ' . $periode_lengkap . ' | Jumlah Responden: ' . $total_responden . ' Orang'
);

$row = 9;
$sheet1->getRowDimension($row)->setRowHeight(28);
$sheet1->setCellValue('A'.$row, 'NO.');
$sheet1->setCellValue('B'.$row, 'UNSUR PELAYANAN');
$sheet1->setCellValue('C'.$row, 'NILAI RATA-RATA (NRR)');
$sheet1->setCellValue('D'.$row, 'NRR TERTIMBANG (× ' . number_format($bobot_penimbang, 3, ',', '.') . ')');
$sheet1->getStyle("A{$row}:D{$row}")->applyFromArray($headerStyle);

$row++;
$startData1 = $row;
foreach ($daftar_unsur as $kode => $nama_u) {
    $sheet1->getRowDimension($row)->setRowHeight(22);
    $sheet1->setCellValue('A'.$row, $kode);
    $sheet1->setCellValue('B'.$row, $nama_u);
    $sheet1->setCellValue('C'.$row, round($nrr_per_unsur[$kode], 3));
    $sheet1->setCellValue('D'.$row, round($nrr_tertimbang_map[$kode], 3));

    $sheet1->getStyle('A'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet1->getStyle('A'.$row)->getFont()->setBold(true);
    $sheet1->getStyle('C'.$row.':D'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet1->getStyle('C'.$row.':D'.$row)->getNumberFormat()->setFormatCode('0.000');
    $row++;
}

// Baris Jumlah NRR Tertimbang
$sheet1->getRowDimension($row)->setRowHeight(22);
$sheet1->mergeCells("A{$row}:B{$row}");
$sheet1->setCellValue('A'.$row, 'Jumlah NRR IKM Tertimbang *)');
$sheet1->setCellValue('C'.$row, '-');
$sheet1->setCellValue('D'.$row, round($total_nrr_tertimbang, 3));
$sheet1->getStyle("A{$row}:D{$row}")->getFont()->setBold(true);
$sheet1->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet1->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet1->getStyle("D{$row}")->getNumberFormat()->setFormatCode('0.000');
$row++;

// Baris IKM Unit Pelayanan
$sheet1->getRowDimension($row)->setRowHeight(24);
$sheet1->mergeCells("A{$row}:C{$row}");
$sheet1->setCellValue('A'.$row, 'IKM UNIT PELAYANAN (Jumlah NRR Tertimbang × 25) **)');
$sheet1->setCellValue('D'.$row, round($ikm_unit, 2));
$sheet1->getStyle("A{$row}:D{$row}")->getFont()->setBold(true)->setSize(11);
$sheet1->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet1->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet1->getStyle("D{$row}")->getNumberFormat()->setFormatCode('0.00');
$sheet1->getStyle("A{$row}:D{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2EFDA');
$row++;

// Baris Mutu Pelayanan
$sheet1->getRowDimension($row)->setRowHeight(24);
$sheet1->mergeCells("A{$row}:C{$row}");
$sheet1->setCellValue('A'.$row, 'MUTU PELAYANAN / KATEGORI KINERJA');
$sheet1->setCellValue('D'.$row, $mutu_label);
$sheet1->getStyle("A{$row}:D{$row}")->getFont()->setBold(true)->setSize(11);
$sheet1->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet1->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet1->getStyle("A{$row}:D{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2EFDA');

$sheet1->getStyle("A{$startData1}:D{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

// Keterangan Mutu
$row += 2;
$sheet1->mergeCells("A{$row}:D{$row}");
$sheet1->setCellValue('A'.$row, 'Kategori Mutu Pelayanan:  A (Sangat Baik): 88,31 - 100,00  |  B (Baik): 76,61 - 88,30  |  C (Kurang Baik): 65,00 - 76,60  |  D (Tidak Baik): 25,00 - 64,99');
$sheet1->getStyle('A'.$row)->getFont()->setSize(9.5)->setItalic(true);

$row += 2;
terapkanTandaTangan($sheet1, 'C', 'D', $row, $tanggal_cetak);


// =========================================================================
// SHEET 2: HASIL INDEKS PERSEPSI ANTI KORUPSI (IPK)
// =========================================================================
$sheet2 = $spreadsheet->createSheet();
$sheet2->setTitle('Hasil IPK');

$sheet2->getColumnDimension('A')->setWidth(10);
$sheet2->getColumnDimension('B')->setWidth(62);
$sheet2->getColumnDimension('C')->setWidth(18);
$sheet2->getColumnDimension('D')->setWidth(18);
$sheet2->getColumnDimension('E')->setWidth(18);

terapkanKopSurat(
    $sheet2,
    'E',
    'LAPORAN HASIL INDEKS PERSEPSI ANTI KORUPSI (IPK / SPAK)',
    'Periode: ' . $periode_lengkap . ' | Jumlah Responden: ' . $total_responden . ' Orang'
);

$row2 = 9;
$sheet2->getRowDimension($row2)->setRowHeight(28);
$sheet2->setCellValue('A'.$row2, 'NO.');
$sheet2->setCellValue('B'.$row2, 'INDIKATOR / PERTANYAAN PERSEPSI ANTI KORUPSI');
$sheet2->setCellValue('C'.$row2, 'NILAI (SKALA 1-6)');
$sheet2->setCellValue('D'.$row2, 'KONVERSI (SKALA 1-4)');
$sheet2->setCellValue('E'.$row2, 'NILAI (0-100)');
$sheet2->getStyle("A{$row2}:E{$row2}")->applyFromArray($headerStyle);

$row2++;
$startData2 = $row2;
$no_ipk = 1;
foreach ($rincian_ipk as $item) {
    $s6   = ($total_responden > 0) ? (float)$item['rata_skor'] : 0;
    $s4   = ($s6 / 6) * 4;
    $s100 = ($s6 / 6) * 100;

    $sheet2->getRowDimension($row2)->setRowHeight(34);
    $sheet2->setCellValue('A'.$row2, $no_ipk++);
    $sheet2->setCellValue('B'.$row2, $item['pertanyaan']);
    $sheet2->setCellValue('C'.$row2, round($s6, 2));
    $sheet2->setCellValue('D'.$row2, round($s4, 2));
    $sheet2->setCellValue('E'.$row2, round($s100, 2));

    $sheet2->getStyle('A'.$row2)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet2->getStyle('B'.$row2)->getAlignment()->setWrapText(true);
    $sheet2->getStyle("C{$row2}:E{$row2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet2->getStyle("C{$row2}:E{$row2}")->getNumberFormat()->setFormatCode('0.00');
    $row2++;
}

// Rata-rata IPK
$sheet2->getRowDimension($row2)->setRowHeight(24);
$sheet2->mergeCells("A{$row2}:B{$row2}");
$sheet2->setCellValue('A'.$row2, 'RATA-RATA INDEKS PERSEPSI ANTI KORUPSI (IPK)');
$sheet2->setCellValue('C'.$row2, round($ipk_skala_6, 2));
$sheet2->setCellValue('D'.$row2, round($ipk_skala_4, 2));
$sheet2->setCellValue('E'.$row2, round($ipk_skala_100, 2));
$sheet2->getStyle("A{$row2}:E{$row2}")->getFont()->setBold(true);
$sheet2->getStyle("A{$row2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet2->getStyle("C{$row2}:E{$row2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet2->getStyle("C{$row2}:E{$row2}")->getNumberFormat()->setFormatCode('0.00');
$sheet2->getStyle("A{$row2}:E{$row2}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2EFDA');

$sheet2->getStyle("A{$startData2}:E{$row2}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
$sheet2->getStyle("A{$startData2}:E{$row2}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

$row2 += 2;
terapkanTandaTangan($sheet2, 'D', 'E', $row2, $tanggal_cetak);


// =========================================================================
// SHEET 3: REKAPITULASI DATA RESPONDEN & MASUKAN
// =========================================================================
$sheet3 = $spreadsheet->createSheet();
$sheet3->setTitle('Data Responden');

$sheet3->getColumnDimension('A')->setWidth(6);
$sheet3->getColumnDimension('B')->setWidth(20);
$sheet3->getColumnDimension('C')->setWidth(24);
$sheet3->getColumnDimension('D')->setWidth(25);
$sheet3->getColumnDimension('E')->setWidth(9);
$sheet3->getColumnDimension('F')->setWidth(15);
$sheet3->getColumnDimension('G')->setWidth(20);
$sheet3->getColumnDimension('H')->setWidth(18);
$sheet3->getColumnDimension('I')->setWidth(32);
$sheet3->getColumnDimension('J')->setWidth(38);

terapkanKopSurat(
    $sheet3,
    'J',
    'LAPORAN REKAPITULASI DATA RESPONDEN & MASUKAN KUESIONER',
    'Periode: ' . $periode_lengkap
);

$row3 = 9;
$sheet3->getRowDimension($row3)->setRowHeight(25);
$sheet3->setCellValue('A'.$row3, 'NO');
$sheet3->setCellValue('B'.$row3, 'WAKTU ISI');
$sheet3->setCellValue('C'.$row3, 'WILAYAH KERJA');
$sheet3->setCellValue('D'.$row3, 'NAMA RESPONDEN');
$sheet3->setCellValue('E'.$row3, 'UMUR');
$sheet3->setCellValue('F'.$row3, 'JENIS KELAMIN');
$sheet3->setCellValue('G'.$row3, 'PEKERJAAN');
$sheet3->setCellValue('H'.$row3, 'NO. HP');
$sheet3->setCellValue('I'.$row3, 'JENIS LAYANAN');
$sheet3->setCellValue('J'.$row3, 'MASUKAN / SARAN / KELUHAN');
$sheet3->getStyle("A{$row3}:J{$row3}")->applyFromArray($headerStyle);

$row3++;
$startData3 = $row3;
if ($list_responden && $list_responden->num_rows > 0) {
    $nr = 1;
    while ($r = $list_responden->fetch_assoc()) {
        $sheet3->getRowDimension($row3)->setRowHeight(28);
        $sheet3->setCellValue('A'.$row3, $nr++);
        $sheet3->setCellValue('B'.$row3, date('d/m/Y - H:i', strtotime($r['waktu_isi'])) . ' WITA');
        $sheet3->setCellValue('C'.$row3, $r['wilker']);
        $sheet3->setCellValue('D'.$row3, $r['nama']);
        $sheet3->setCellValue('E'.$row3, (int)$r['umur']);
        $sheet3->setCellValue('F'.$row3, $r['jenis_kelamin']);
        $sheet3->setCellValue('G'.$row3, $r['pekerjaan']);
        $sheet3->setCellValueExplicit('H'.$row3, $r['no_hp'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet3->setCellValue('I'.$row3, $r['jenis_layanan']);
        $sheet3->setCellValue('J'.$row3, $r['masukan']);

        $sheet3->getStyle('A'.$row3)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet3->getStyle('B'.$row3)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet3->getStyle('C'.$row3)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet3->getStyle('E'.$row3)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet3->getStyle('F'.$row3)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet3->getStyle('H'.$row3)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet3->getStyle('I'.$row3.':J'.$row3)->getAlignment()->setWrapText(true);
        $row3++;
    }
} else {
    $sheet3->mergeCells("A{$row3}:J{$row3}");
    $sheet3->setCellValue('A'.$row3, 'TIDAK ADA DATA RESPONDEN PADA FILTER & PERIODE INI');
    $sheet3->getStyle('A'.$row3)->getFont()->setBold(true);
    $sheet3->getStyle('A'.$row3)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $row3++;
}

$sheet3->getStyle("A{$startData3}:J".($row3-1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
$sheet3->getStyle("A{$startData3}:J".($row3-1))->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

$row3 += 2;
terapkanTandaTangan($sheet3, 'I', 'J', $row3, $tanggal_cetak);

// Kembalikan fokus ke sheet pertama saat file dibuka
$spreadsheet->setActiveSheetIndex(0);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $nama_file . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>