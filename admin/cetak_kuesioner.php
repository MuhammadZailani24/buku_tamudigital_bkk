<?php
// admin/cetak_kuesioner.php
session_start();
if (!isset($_SESSION['admin_username'])) { header("Location: login.php"); exit; }

error_reporting(0);
@ini_set('display_errors', 0);
date_default_timezone_set('Asia/Makassar');
require_once '../config/database.php';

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

// Label Periode & Wilker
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
$periode_lengkap = $label_periode . ' | Wilker: ' . htmlspecialchars($label_wilker);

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

// Rincian Indeks Persepsi Anti Korupsi (IPK)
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

// Data Responden Lengkap
$list_responden = $conn->query("SELECT * FROM kuesioner_responden WHERE $where_resp ORDER BY waktu_isi ASC");

// Tanggal & Nama File Resmi
$bulan_indo = array('01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember');
$tanggal_cetak = date('d') . ' ' . $bulan_indo[date('m')] . ' ' . date('Y');
$nama_hari_indo = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$hari_ini = $nama_hari_indo[date('w')];
$nama_file_pdf = "Laporan_IKM_IPK_Responden_" . $hari_ini . "_" . date('d-m-Y_H-i-s');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $nama_file_pdf; ?></title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11px;
            color: #000;
            margin: 0;
            padding: 20px 40px;
        }
        /* Kop Surat Sama Persis dengan export_pdf.php */
        .kop-surat { width: 100%; border-collapse: collapse; margin-bottom: 2px; }
        .kop-surat td { border: none; padding: 0; vertical-align: middle; }
        .teks-kop { text-align: center; }
        .teks-kop h3 { margin: 0; font-size: 16px; font-weight: normal; }
        .teks-kop h1 { margin: 2px 0; font-size: 19px; font-weight: bold; }
        .teks-kop p { margin: 2px 0; font-size: 11.5px; }
        .garis-ganda { border-top: 3px solid #000; border-bottom: 1px solid #000; height: 2px; margin-bottom: 20px; padding: 0; }

        .judul-laporan { text-align: center; margin-bottom: 18px; }
        .judul-laporan h2 { margin: 0; font-size: 14px; text-decoration: underline; font-weight: bold; }
        .judul-laporan p { margin: 5px 0 0 0; font-size: 12px; }

        .sub-bagian {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12.5px;
            font-weight: bold;
            margin: 18px 0 6px 0;
            text-transform: uppercase;
        }

        table.data-tabel {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 14px;
            font-family: 'Arial', sans-serif;
            font-size: 10px;
        }
        table.data-tabel th, table.data-tabel td {
            border: 1px solid #000;
            padding: 6px 6px;
            vertical-align: middle;
        }
        table.data-tabel th {
            font-weight: bold;
            text-align: center;
            background-color: #f2f2f2;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }

        .keterangan-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 18px;
            font-family: 'Arial', sans-serif;
            font-size: 9.5px;
            page-break-inside: avoid;
        }
        .keterangan-box {
            border: 1px solid #000;
            padding: 8px 10px;
            line-height: 1.45;
        }

        /* Tanda Tangan Sama Persis dengan export_pdf.php */
        .signature-box { width: 100%; margin-top: 35px; font-family: 'Times New Roman', Times, serif; page-break-inside: avoid; }
        .signature-content { float: right; width: 280px; text-align: center; }
        .signature-content p { margin: 2px 0; font-size: 12px; }
        .signature-name { margin-top: 70px !important; font-weight: bold; text-decoration: underline; }

        .page-break { page-break-before: always; }

        /* Toolbar Kontrol (Tidak ikut tercetak) */
        .toolbar-top {
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            padding: 12px 18px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            font-family: 'Arial', sans-serif;
            font-size: 12.5px;
        }
        .toolbar-top label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-right: 14px;
            cursor: pointer;
            font-weight: bold;
            color: #1E293B;
        }

        @media print {
            @page { size: A4 portrait; margin: 12mm; }
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

    <!-- TOOLBAR KONTROL BAGIAN CETAK -->
    <div class="toolbar-top no-print">
        <div>
            <span style="color:#475569; margin-right:10px;">Pilih bagian laporan:</span>
            <label><input type="checkbox" checked onchange="toggleBagian('bagian-ikm', this.checked)"> Hasil IKM</label>
            <label><input type="checkbox" checked onchange="toggleBagian('bagian-ipk', this.checked)"> Hasil IPK (Anti Korupsi)</label>
            <label><input type="checkbox" checked onchange="toggleBagian('bagian-responden', this.checked)"> Data Responden</label>
        </div>
        <div>
            <button onclick="window.print()" style="padding: 9px 18px; background-color: #1E3A8A; color: white; border: none; border-radius: 5px; cursor: pointer; font-family: 'Arial', sans-serif; font-weight: bold;">🖨️ Cetak / Simpan PDF</button>
            <button onclick="window.close()" style="padding: 9px 18px; margin-left: 8px; background-color: #64748B; color: white; border: none; border-radius: 5px; cursor: pointer; font-family: 'Arial', sans-serif; font-weight: bold;">❌ Tutup</button>
        </div>
    </div>

    <!-- KOP SURAT RESMI -->
    <table class="kop-surat">
        <tr>
            <td width="15%" class="text-center"><img src="../assets/images/logo_bkk.webp" style="width: 120px; height: auto;"></td>
            <td width="70%" class="teks-kop">
                <h3>KEMENTERIAN KESEHATAN REPUBLIK INDONESIA</h3>
                <h1>BALAI KEKARANTINAAN KESEHATAN KELAS I BANJARMASIN</h1>
                <p>Jl. Belitung Darat No.118A, Belitung Selatan, Kec. Banjarmasin Barat, Kalimantan Selatan</p>
                <p>Telepon: (0511) 3353948 | Email: balaikarkesbanjarmasin@kemkes.go.id</p>
            </td>
            <td width="15%" class="text-center"><img src="../assets/images/karantina.webp" style="width: 80px; height: auto;"></td>
        </tr>
    </table>
    <div class="garis-ganda"></div>

    <div class="judul-laporan">
        <h2>LAPORAN HASIL SURVEI KEPUASAN MASYARAKAT (IKM) &amp; PERSEPSI ANTI KORUPSI (IPK)</h2>
        <p>Periode: <?= $periode_lengkap; ?> | Jumlah Responden: <strong><?= $total_responden; ?> Orang</strong></p>
    </div>

    <!-- ========================================================== -->
    <!-- I. HASIL INDEKS KEPUASAN MASYARAKAT (IKM)                  -->
    <!-- ========================================================== -->
    <div id="bagian-ikm">
        <div class="sub-bagian">I. Hasil Indeks Kepuasan Masyarakat (IKM)</div>
        <table class="data-tabel">
            <thead>
                <tr>
                    <th width="8%">NO.</th>
                    <th width="50%">UNSUR PELAYANAN</th>
                    <th width="20%">NILAI RATA-RATA (NRR)</th>
                    <th width="22%">NRR TERTIMBANG<br>(× <?= number_format($bobot_penimbang, 3, ',', '.'); ?>)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftar_unsur as $kode => $nama_u): ?>
                    <tr>
                        <td class="text-center"><strong><?= $kode; ?></strong></td>
                        <td><?= $nama_u; ?></td>
                        <td class="text-center"><strong><?= number_format($nrr_per_unsur[$kode], 3, ',', '.'); ?></strong></td>
                        <td class="text-center"><?= number_format($nrr_tertimbang_map[$kode], 3, ',', '.'); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="background-color: #f9fafb; -webkit-print-color-adjust: exact;">
                    <td colspan="2" class="text-right"><strong>Jumlah NRR IKM Tertimbang *)</strong></td>
                    <td class="text-center">-</td>
                    <td class="text-center"><strong><?= number_format($total_nrr_tertimbang, 3, ',', '.'); ?></strong></td>
                </tr>
                <tr style="background-color: #E2EFDA; -webkit-print-color-adjust: exact;">
                    <td colspan="3" class="text-right" style="font-size: 11px;"><strong>IKM UNIT PELAYANAN (Jumlah NRR Tertimbang × 25) **)</strong></td>
                    <td class="text-center" style="font-size: 11.5px;"><strong><?= number_format($ikm_unit, 2, ',', '.'); ?></strong></td>
                </tr>
                <tr style="background-color: #E2EFDA; -webkit-print-color-adjust: exact;">
                    <td colspan="3" class="text-right"><strong>MUTU PELAYANAN / KATEGORI KINERJA</strong></td>
                    <td class="text-center"><strong><?= $mutu_label; ?></strong></td>
                </tr>
            </tbody>
        </table>

        <div class="keterangan-grid">
            <div class="keterangan-box">
                <strong>Keterangan Rumus:</strong><br>
                - U1 - U9 = Unsur-Unsur pelayanan<br>
                - NRR Per Unsur = Jumlah nilai per unsur ÷ Jumlah kuesioner terisi<br>
                - NRR Tertimbang = NRR per unsur × <?= number_format($bobot_penimbang, 3, ',', '.'); ?><br>
                - IKM Unit Pelayanan = Jumlah NRR Tertimbang × 25
            </div>
            <div class="keterangan-box">
                <strong>Mutu Pelayanan:</strong><br>
                - <strong>A (Sangat Baik)</strong> : 88,31 - 100,00<br>
                - <strong>B (Baik)</strong> : 76,61 - 88,30<br>
                - <strong>C (Kurang Baik)</strong> : 65,00 - 76,60<br>
                - <strong>D (Tidak Baik)</strong> : 25,00 - 64,99
            </div>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- II. HASIL INDEKS PERSEPSI ANTI KORUPSI (IPK)               -->
    <!-- ========================================================== -->
    <div id="bagian-ipk" style="page-break-inside: avoid;">
        <div class="sub-bagian">II. Hasil Indeks Persepsi Anti Korupsi (IPK / SPAK)</div>
        <table class="data-tabel">
            <thead>
                <tr>
                    <th width="6%">NO.</th>
                    <th width="55%">INDIKATOR / PERTANYAAN PERSEPSI ANTI KORUPSI</th>
                    <th width="13%">NILAI<br>(SKALA 1–6)</th>
                    <th width="13%">KONVERSI<br>(SKALA 1–4)</th>
                    <th width="13%">NILAI<br>(0–100)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no_ipk = 1;
                foreach ($rincian_ipk as $item): 
                    $s6   = ($total_responden > 0) ? (float)$item['rata_skor'] : 0;
                    $s4   = ($s6 / 6) * 4;
                    $s100 = ($s6 / 6) * 100;
                ?>
                    <tr>
                        <td class="text-center"><strong><?= $no_ipk++; ?></strong></td>
                        <td><?= htmlspecialchars($item['pertanyaan']); ?></td>
                        <td class="text-center"><?= number_format($s6, 2, ',', '.'); ?></td>
                        <td class="text-center"><?= number_format($s4, 2, ',', '.'); ?></td>
                        <td class="text-center"><?= number_format($s100, 2, ',', '.'); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="background-color: #E2EFDA; -webkit-print-color-adjust: exact;">
                    <td colspan="2" class="text-right"><strong>RATA-RATA INDEKS PERSEPSI ANTI KORUPSI (IPK)</strong></td>
                    <td class="text-center"><strong><?= number_format($ipk_skala_6, 2, ',', '.'); ?></strong></td>
                    <td class="text-center"><strong><?= number_format($ipk_skala_4, 2, ',', '.'); ?></strong></td>
                    <td class="text-center"><strong><?= number_format($ipk_skala_100, 2, ',', '.'); ?></strong></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- ========================================================== -->
    <!-- III. REKAPITULASI DATA RESPONDEN & MASUKAN / SARAN         -->
    <!-- ========================================================== -->
    <div id="bagian-responden" class="page-break">
        <div class="sub-bagian">III. Rekapitulasi Data Responden &amp; Masukan / Saran</div>
        <table class="data-tabel">
            <thead>
                <tr>
                    <th width="5%">NO.</th>
                    <th width="11%">WAKTU</th>
                    <th width="14%">WILKER</th>
                    <th width="20%">NAMA &amp; PROFIL</th>
                    <th width="22%">JENIS LAYANAN</th>
                    <th width="28%">MASUKAN / SARAN / KELUHAN</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($list_responden && $list_responden->num_rows > 0): ?>
                    <?php $nr = 1; while ($r = $list_responden->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center"><?= $nr++; ?></td>
                            <td class="text-center"><?= date('d/m/Y H:i', strtotime($r['waktu_isi'])); ?></td>
                            <td class="text-center"><strong><?= htmlspecialchars($r['wilker']); ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($r['nama']); ?></strong><br>
                                <?= (int)$r['umur']; ?> th, <?= htmlspecialchars($r['jenis_kelamin']); ?><br>
                                <?= htmlspecialchars($r['pekerjaan']); ?><br>
                                HP: <?= htmlspecialchars($r['no_hp']); ?>
                            </td>
                            <td><?= htmlspecialchars($r['jenis_layanan']); ?></td>
                            <td><?= nl2br(htmlspecialchars($r['masukan'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center" style="padding: 18px; font-weight: bold;">TIDAK ADA DATA RESPONDEN PADA PERIODE INI</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- BLOK TANDA TANGAN RESMI -->
    <div class="signature-box">
        <div class="signature-content">
            <p>Banjarmasin, <?= $tanggal_cetak; ?></p>
            <p style="font-weight: bold;">PPID BKK Kelas I Banjarmasin</p>
            <p class="signature-name">Tim Pelayanan Informasi Publik</p>
        </div>
        <div style="clear: both;"></div>
    </div>

    <div class="no-print" style="margin-top: 35px; text-align: center;">
        <button onclick="window.print()" style="padding: 12px 25px; background-color: #1E3A8A; color: white; border: none; border-radius: 5px; cursor: pointer; font-family: 'Arial', sans-serif; font-weight: bold; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">🖨️ Cetak / Simpan PDF Sekarang</button>
        <button onclick="window.close()" style="padding: 12px 25px; margin-left: 10px; background-color: #64748B; color: white; border: none; border-radius: 5px; cursor: pointer; font-family: 'Arial', sans-serif; font-weight: bold; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">❌ Tutup Halaman</button>
    </div>

    <script>
        function toggleBagian(id, show) {
            var el = document.getElementById(id);
            if (el) el.style.display = show ? 'block' : 'none';
        }
        window.onload = function() {
            setTimeout(function() { window.print(); }, 500);
        };
    </script>
</body>
</html>