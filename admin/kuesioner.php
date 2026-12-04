<?php
// admin/kuesioner.php
session_start();
if (!isset($_SESSION['admin_username'])) { header("Location: login.php"); exit; }

date_default_timezone_set('Asia/Makassar');
require_once '../config/database.php';

$is_superadmin = ($_SESSION['admin_role'] === 'super_admin');
$admin_wilker  = $_SESSION['admin_wilker'];

// ==========================================================
// AKSI ADMIN & SUPER ADMIN: TAMBAH / HAPUS PERTANYAAN
// ==========================================================
$pesan_sukses = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_soal'])) {
    if ($_POST['aksi_soal'] === 'tambah') {
        $kat_survei = $_POST['kategori_survei'] === 'korupsi' ? 'korupsi' : 'pelayanan';
        $pertanyaan = trim($_POST['pertanyaan']);
        $unsur      = ($kat_survei === 'pelayanan') ? trim($_POST['unsur']) : NULL;
        $tipe_opsi  = ($kat_survei === 'korupsi') ? trim($_POST['tipe_opsi']) : 'setuju_4';
        $is_reverse = ($kat_survei === 'korupsi' && isset($_POST['is_reverse']) && $_POST['is_reverse'] == '1') ? 1 : 0;

        if ($pertanyaan !== '') {
            $q_max = $conn->query("SELECT COALESCE(MAX(urutan), 0) + 1 AS next_urutan FROM kuesioner_pertanyaan WHERE kategori_survei = '$kat_survei'");
            $urutan = $q_max ? (int)$q_max->fetch_assoc()['next_urutan'] : 1;

            $stmt = $conn->prepare("INSERT INTO kuesioner_pertanyaan (kategori_survei, unsur, pertanyaan, tipe_opsi, is_reverse, urutan, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->bind_param("ssssii", $kat_survei, $unsur, $pertanyaan, $tipe_opsi, $is_reverse, $urutan);
            $stmt->execute();
            $stmt->close();
            $pesan_sukses = "Pertanyaan baru berhasil ditambahkan! Nilai penilaian tetap terjaga pada skala standar.";
        }
    } elseif ($_POST['aksi_soal'] === 'hapus') {
        $id_hapus = (int)$_POST['id_pertanyaan'];
        $conn->query("UPDATE kuesioner_pertanyaan SET is_active = 0 WHERE id_pertanyaan = $id_hapus");
        $pesan_sukses = "Pertanyaan berhasil dihapus dari formulir aktif.";
    }
}

// ==========================================================
// FILTER WILAYAH KERJA (RBAC) & PERIODE
// ==========================================================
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

// Parameter URL untuk tombol Cetak PDF & Export Excel
$export_query = http_build_query([
    'wilker' => $filter_wilker,
    'bulan'  => $filter_bulan,
    'tahun'  => $filter_tahun
]);

// Jumlah Responden Terfilter
$q_total_resp = $conn->query("SELECT COUNT(*) AS total FROM kuesioner_responden WHERE $where_resp");
$total_responden = $q_total_resp ? (int)$q_total_resp->fetch_assoc()['total'] : 0;

// Daftar 9 Unsur Pelayanan Standar Permenpan RB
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

// Hitung NRR per Unsur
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
    $mutu_huruf = '-';
    $mutu_label = 'Belum Ada Data';
    $mutu_color = '#64748B';
} elseif ($ikm_unit >= 88.31) {
    $mutu_huruf = 'A';
    $mutu_label = 'Sangat Baik (88,31 - 100,00)';
    $mutu_color = '#15803D';
} elseif ($ikm_unit >= 76.61) {
    $mutu_huruf = 'B';
    $mutu_label = 'Baik (76,61 - 88,30)';
    $mutu_color = '#1D4ED8';
} elseif ($ikm_unit >= 65.00) {
    $mutu_huruf = 'C';
    $mutu_label = 'Kurang Baik (65,00 - 76,60)';
    $mutu_color = '#D97706';
} else {
    $mutu_huruf = 'D';
    $mutu_label = 'Tidak Baik (25,00 - 64,99)';
    $mutu_color = '#DC2626';
}

// Hitung Nilai Survei Persepsi Korupsi (IPK / SPAK)
$ipk_skala_6   = 0.0;
$ipk_skala_4   = 0.0;
$ipk_skala_100 = 0.0;
$rincian_ipk   = [];

$q_ipk_list = $conn->query("SELECT p.id_pertanyaan, p.pertanyaan, p.is_reverse, COALESCE(AVG(j.skor), 0) AS rata_skor
                            FROM kuesioner_pertanyaan p
                            LEFT JOIN (
                                SELECT j.id_pertanyaan, j.skor
                                FROM kuesioner_jawaban j
                                JOIN kuesioner_responden r ON j.id_responden = r.id_responden
                                WHERE j.kategori_survei = 'korupsi' AND ($where_join)
                            ) j ON p.id_pertanyaan = j.id_pertanyaan
                            WHERE p.kategori_survei = 'korupsi' AND p.is_active = 1
                            GROUP BY p.id_pertanyaan, p.pertanyaan, p.is_reverse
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

// Ambil Daftar Pertanyaan Aktif untuk Tab Kelola Pertanyaan
$soal_korupsi_aktif   = $conn->query("SELECT * FROM kuesioner_pertanyaan WHERE kategori_survei = 'korupsi' AND is_active = 1 ORDER BY urutan ASC, id_pertanyaan ASC");
$soal_pelayanan_aktif = $conn->query("SELECT * FROM kuesioner_pertanyaan WHERE kategori_survei = 'pelayanan' AND is_active = 1 ORDER BY urutan ASC, id_pertanyaan ASC");

// Ambil Daftar Responden Terbaru
$list_responden = $conn->query("SELECT * FROM kuesioner_responden WHERE $where_resp ORDER BY waktu_isi DESC LIMIT 100");

include 'includes/header.php';
?>

<style>
    .skm-wrap { padding: 10px 0 40px; color: #1E293B; }
    .skm-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        padding: 22px 24px;
        margin-bottom: 22px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    }
    .top-action-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }
    .skm-tabs {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .skm-tab-btn {
        padding: 11px 18px;
        border-radius: 10px;
        border: 1px solid #CBD5E1;
        background: #FFFFFF;
        font-weight: 700;
        font-size: 13.5px;
        color: #475569;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .skm-tab-btn.active {
        background: #166534;
        color: #FFFFFF;
        border-color: #166534;
    }
    .export-group {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .btn-export-pdf {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: #DC2626;
        color: #FFFFFF;
        text-decoration: none;
        padding: 10px 16px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
        box-shadow: 0 4px 10px rgba(220, 38, 38, 0.2);
        transition: all 0.2s ease;
    }
    .btn-export-pdf:hover { background: #B91C1C; transform: translateY(-1px); }

    .btn-export-excel {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: #15803D;
        color: #FFFFFF;
        text-decoration: none;
        padding: 10px 16px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
        box-shadow: 0 4px 10px rgba(21, 128, 61, 0.2);
        transition: all 0.2s ease;
    }
    .btn-export-excel:hover { background: #166534; transform: translateY(-1px); }

    .tab-pane { display: none; }
    .tab-pane.active { display: block; }

    .score-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 16px;
        margin-bottom: 22px;
    }
    .score-box {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        padding: 18px 20px;
    }
    .score-box small { font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; }
    .score-box .big-num { font-size: 32px; font-weight: 800; color: #0F172A; margin: 6px 0; }

    .tbl-ikm { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .tbl-ikm th, .tbl-ikm td {
        border: 1px solid #CBD5E1;
        padding: 10px 14px;
        text-align: left;
    }
    .tbl-ikm th { background: #F1F5F9; font-weight: 700; color: #0F172A; }
    .tbl-ikm td.num, .tbl-ikm th.num { text-align: center; font-variant-numeric: tabular-nums; }

    .filter-bar {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        align-items: flex-end;
        margin-bottom: 20px;
    }
    .filter-bar select, .filter-bar input, .form-ctrl {
        padding: 9px 12px;
        border: 1px solid #CBD5E1;
        border-radius: 8px;
        font-size: 13.5px;
    }
    .btn-green {
        background: #16A34A;
        color: #fff;
        border: none;
        padding: 10px 18px;
        border-radius: 8px;
        font-weight: 700;
        cursor: pointer;
    }
    .btn-red {
        background: #EF4444;
        color: #fff;
        border: none;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }
    .alert-ok {
        background: #DCFCE7;
        color: #166534;
        border: 1px solid #86EFAC;
        padding: 12px 16px;
        border-radius: 10px;
        font-weight: 600;
        margin-bottom: 18px;
    }
    @media (max-width: 900px) {
        .ikm-split-grid { grid-template-columns: 1fr !important; }
    }
</style>

<div class="content-wrapper skm-wrap">
    <?php if ($pesan_sukses !== ''): ?>
        <div class="alert-ok">✅ <?= htmlspecialchars($pesan_sukses); ?></div>
    <?php endif; ?>

    <!-- Navigasi Tab & Tombol Export PDF / Excel (Tunggal) -->
    <div class="top-action-bar">
        <div class="skm-tabs">
            <button type="button" class="skm-tab-btn active" onclick="bukaTab('tab-hasil', this)">📊 Hasil Penilaian IKM & IPK</button>
            <button type="button" class="skm-tab-btn" onclick="bukaTab('tab-responden', this)">💬 Data Responden & Masukan (<?= $total_responden; ?>)</button>
            <button type="button" class="skm-tab-btn" onclick="bukaTab('tab-soal', this)">⚙️ Kelola Pertanyaan</button>
        </div>

        <div class="export-group" id="globalExportGroup">
            <a href="cetak_kuesioner.php?<?= $export_query; ?>" target="_blank" class="btn-export-pdf">
                🖨️ Cetak / Simpan PDF
            </a>
            <a href="export_excel_kuesioner.php?<?= $export_query; ?>" class="btn-export-excel">
                📥 Export Excel (.xlsx)
            </a>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- TAB 1: HASIL PENILAIAN IKM & PERSEPSI KORUPSI              -->
    <!-- ========================================================== -->
    <div id="tab-hasil" class="tab-pane active">
        <div class="skm-card">
            <h3 style="margin-bottom: 14px; color: #166534;">Filter Hasil Penilaian Survei</h3>
            <form method="GET" class="filter-bar">
                <?php if ($is_superadmin): ?>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Wilayah Kerja</label>
                        <select name="wilker">
                            <option value="">-- Semua Wilayah Kerja --</option>
                            <?php 
                            $all_w = array_keys(BKK_WILKER);
                            foreach ($all_w as $w): ?>
                                <option value="<?= $w; ?>" <?= ($filter_wilker === $w) ? 'selected' : ''; ?>><?= $w; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Wilayah Kerja</label>
                        <input type="text" value="<?= htmlspecialchars($admin_wilker); ?>" readonly style="background:#F1F5F9; font-weight:700;">
                    </div>
                <?php endif; ?>

                <div>
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Bulan</label>
                    <select name="bulan">
                        <option value="">Semua Bulan</option>
                        <?php 
                        $bln_nama = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
                        foreach ($bln_nama as $num => $nm): ?>
                            <option value="<?= $num; ?>" <?= ($filter_bulan == $num) ? 'selected' : ''; ?>><?= $nm; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Tahun</label>
                    <select name="tahun">
                        <option value="">Semua Tahun</option>
                        <?php for ($th = 2025; $th <= 2028; $th++): ?>
                            <option value="<?= $th; ?>" <?= ($filter_tahun == $th) ? 'selected' : ''; ?>><?= $th; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <button type="submit" class="btn-green">Terapkan Filter</button>
                <a href="kuesioner.php" style="padding: 10px 14px; font-size:13px; color:#64748B; text-decoration:none; font-weight:600;">Reset</a>
            </form>

            <!-- Ringkasan Angka Utama -->
            <div class="score-grid">
                <div class="score-box" style="border-left: 5px solid #16A34A;">
                    <small>IKM Unit Pelayanan (NRR Tertimbang × 25)</small>
                    <div class="big-num" style="color: <?= $mutu_color; ?>;"><?= number_format($ikm_unit, 2, ',', '.'); ?></div>
                    <div style="font-size:13px; font-weight:700; color: <?= $mutu_color; ?>;">
                        Mutu Pelayanan: <?= $mutu_huruf; ?> — <?= $mutu_label; ?>
                    </div>
                </div>

                <div class="score-box" style="border-left: 5px solid #2563EB;">
                    <small>Indeks Persepsi Anti Korupsi (IPK)</small>
                    <div class="big-num" style="color: #1E40AF;"><?= number_format($ipk_skala_100, 2, ',', '.'); ?> <span style="font-size:15px; color:#64748B;">/ 100</span></div>
                    <div style="font-size:12.5px; color:#475569;">
                        Skala 6: <strong><?= number_format($ipk_skala_6, 2, ',', '.'); ?></strong> · Konversi Skala 4: <strong><?= number_format($ipk_skala_4, 2, ',', '.'); ?></strong>
                    </div>
                </div>

                <div class="score-box" style="border-left: 5px solid #0F766E;">
                    <small>Total Kuesioner Terisi</small>
                    <div class="big-num"><?= $total_responden; ?></div>
                    <div style="font-size:12.5px; color:#475569;">
                        Lokasi: <strong><?= $filter_wilker !== '' ? htmlspecialchars($filter_wilker) : 'Semua Wilker'; ?></strong>
                    </div>
                </div>
            </div>

            <!-- Tabel Rincian U1 - U9 Sesuai Rumus -->
            <h4 style="margin-bottom: 10px; color: #0F172A;">1. Rincian Indeks Kepuasan Masyarakat (IKM) per Unsur Pelayanan</h4>
            <div class="ikm-split-grid" style="display: grid; grid-template-columns: 1.6fr 1fr; gap: 22px; align-items: start; margin-bottom: 28px;">
                <div style="overflow-x: auto;">
                    <table class="tbl-ikm">
                        <thead>
                            <tr>
                                <th class="num" style="width: 60px;">No.</th>
                                <th>UNSUR PELAYANAN</th>
                                <th class="num" style="width: 140px;">NILAI RATA-RATA (NRR)</th>
                                <th class="num" style="width: 150px;">NRR TERTIMBANG (× <?= number_format($bobot_penimbang, 3, ',', '.'); ?>)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftar_unsur as $kode => $nama_u): ?>
                                <tr>
                                    <td class="num"><strong><?= $kode; ?></strong></td>
                                    <td><?= $nama_u; ?></td>
                                    <td class="num"><strong><?= number_format($nrr_per_unsur[$kode], 3, ',', '.'); ?></strong></td>
                                    <td class="num"><?= number_format($nrr_tertimbang_map[$kode], 3, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr style="background: #F0FDF4; font-weight: 800;">
                                <td colspan="2" style="text-align: right;">Jumlah NRR IKM Tertimbang *)</td>
                                <td class="num">-</td>
                                <td class="num" style="color: #166534;"><?= number_format($total_nrr_tertimbang, 3, ',', '.'); ?></td>
                            </tr>
                            <tr style="background: #DCFCE7; font-weight: 800; font-size: 15px;">
                                <td colspan="3" style="text-align: right; color: #14532D;">IKM UNIT PELAYANAN (Jumlah NRR Tertimbang × 25) **)</td>
                                <td class="num" style="color: #14532D;"><?= number_format($ikm_unit, 2, ',', '.'); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 14px; padding: 18px; font-size: 13px; line-height: 1.6;">
                    <strong style="display:block; margin-bottom:8px; color:#0F172A;">Keterangan Rumus:</strong>
                    <ul style="padding-left: 18px; margin-bottom: 14px; color: #334155;">
                        <li><strong>U1 - U9</strong> = Unsur-Unsur pelayanan</li>
                        <li><strong>NRR Per Unsur</strong> = Jumlah nilai per unsur dibagi jumlah kuesioner terisi</li>
                        <li><strong>NRR Tertimbang</strong> = NRR per unsur × <?= number_format($bobot_penimbang, 3, ',', '.'); ?></li>
                        <li><strong>IKM Unit Pelayanan</strong> = Jumlah NRR Tertimbang × 25</li>
                    </ul>

                    <strong style="display:block; margin-bottom:6px; color:#0F172A; border-top:1px solid #CBD5E1; padding-top:10px;">Mutu Pelayanan:</strong>
                    <div style="font-size: 12.5px;">
                        <div><strong style="color:#15803D;">A (Sangat Baik)</strong> : 88,31 - 100,00</div>
                        <div><strong style="color:#1D4ED8;">B (Baik)</strong> : 76,61 - 88,30</div>
                        <div><strong style="color:#D97706;">C (Kurang Baik)</strong> : 65,00 - 76,60</div>
                        <div><strong style="color:#DC2626;">D (Tidak Baik)</strong> : 25,00 - 64,99</div>
                    </div>
                </div>
            </div>

            <!-- Tabel Rincian Indeks Persepsi Anti Korupsi (IPK) -->
            <h4 style="margin-bottom: 10px; color: #1E3A8A;">2. Rincian Indeks Persepsi Anti Korupsi (IPK) per Indikator</h4>
            <div style="overflow-x: auto;">
                <table class="tbl-ikm">
                    <thead>
                        <tr>
                            <th class="num" style="width: 55px;">No.</th>
                            <th>INDIKATOR / PERTANYAAN PERSEPSI ANTI KORUPSI</th>
                            <th class="num" style="width: 130px;">NILAI (SKALA 6)</th>
                            <th class="num" style="width: 130px;">KONVERSI (SKALA 4)</th>
                            <th class="num" style="width: 130px;">NILAI (SKALA 100)</th>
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
                                <td class="num"><strong><?= $no_ipk++; ?></strong></td>
                                <td><?= htmlspecialchars($item['pertanyaan']); ?></td>
                                <td class="num"><strong><?= number_format($s6, 2, ',', '.'); ?></strong></td>
                                <td class="num"><?= number_format($s4, 2, ',', '.'); ?></td>
                                <td class="num"><?= number_format($s100, 2, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background: #EFF6FF; font-weight: 800; color: #1E3A8A;">
                            <td colspan="2" style="text-align: right;">RATA-RATA INDEKS PERSEPSI ANTI KORUPSI (IPK)</td>
                            <td class="num"><?= number_format($ipk_skala_6, 2, ',', '.'); ?> / 6,00</td>
                            <td class="num"><?= number_format($ipk_skala_4, 2, ',', '.'); ?> / 4,00</td>
                            <td class="num"><?= number_format($ipk_skala_100, 2, ',', '.'); ?> / 100</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- TAB 2: DATA RESPONDEN & MASUKAN / SARAN                    -->
    <!-- ========================================================== -->
    <div id="tab-responden" class="tab-pane">
        <div class="skm-card" style="overflow-x: auto;">
            <h3 style="margin: 0 0 14px 0; color: #166534;">Daftar Responden & Komentar Masuk</h3>

            <table class="tbl-ikm">
                <thead>
                    <tr>
                        <th class="num" style="width:45px;">No</th>
                        <th>Waktu</th>
                        <th>Wilker</th>
                        <th>Responden</th>
                        <th>Kontak & Email</th>
                        <th>Layanan Diterima</th>
                        <th>Masukan / Saran / Keluhan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($list_responden && $list_responden->num_rows > 0): ?>
                        <?php $nr = 1; while ($r = $list_responden->fetch_assoc()): ?>
                            <tr>
                                <td class="num"><?= $nr++; ?></td>
                                <td style="white-space:nowrap;"><?= date('d/m/Y H:i', strtotime($r['waktu_isi'])); ?></td>
                                <td><strong><?= htmlspecialchars($r['wilker']); ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($r['nama']); ?></strong><br>
                                    <small style="color:#64748B;"><?= $r['umur']; ?> th · <?= htmlspecialchars($r['jenis_kelamin']); ?> · <?= htmlspecialchars($r['pekerjaan']); ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($r['no_hp']); ?><br>
                                    <small style="color:#64748B;"><?= htmlspecialchars($r['email']); ?></small>
                                </td>
                                <td><?= htmlspecialchars($r['jenis_layanan']); ?></td>
                                <td><?= nl2br(htmlspecialchars($r['masukan'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align:center; padding:30px; color:#64748B;">Belum ada responden pada filter ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- TAB 3: KELOLA PERTANYAAN (TAMBAH / HAPUS)                  -->
    <!-- ========================================================== -->
    <div id="tab-soal" class="tab-pane">
        <div class="skm-card">
            <h3 style="margin-bottom: 6px; color: #166534;">Tambah Pertanyaan Baru</h3>
            <p style="font-size: 13px; color: #64748B; margin-bottom: 16px;">
                Penambahan atau penghapusan butir pertanyaan tidak akan mengubah skala nilai akhir (IKM tetap 25,00–100,00 karena dihitung dari rata-rata tiap unsur U1–U9).
            </p>

            <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; align-items: end;">
                <input type="hidden" name="aksi_soal" value="tambah">

                <div>
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Jenis Survei</label>
                    <select name="kategori_survei" id="pilihKatSurvei" class="form-ctrl" style="width:100%;" onchange="aturFormSoal()">
                        <option value="pelayanan">Kualitas Pelayanan Publik (Skala 1-4)</option>
                        <option value="korupsi">Persepsi Korupsi (Skala 1-6)</option>
                    </select>
                </div>

                <div id="boxUnsur">
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Masuk ke Unsur Pelayanan</label>
                    <select name="unsur" class="form-ctrl" style="width:100%;">
                        <?php foreach ($daftar_unsur as $kd => $nm): ?>
                            <option value="<?= $kd; ?>"><?= $kd; ?> - <?= $nm; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="boxOpsiKorupsi" style="display:none;">
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Pilihan Jawaban & Arah Nilai</label>
                    <select name="tipe_opsi" class="form-ctrl" style="width:100%;">
                        <option value="frekuensi_6">Tidak Pernah - Selalu</option>
                        <option value="mudah_6">Sangat Tidak Mudah - Sangat Mudah</option>
                        <option value="baik_6">Sangat Tidak Baik - Sangat Baik</option>
                        <option value="ada_6">Tidak Ada - Sangat Banyak</option>
                    </select>
                </div>

                <div id="boxReverse" style="display:none;">
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Sifat Pertanyaan</label>
                    <select name="is_reverse" class="form-ctrl" style="width:100%;">
                        <option value="1">Negatif (Tidak Pernah = Nilai Tertinggi 6)</option>
                        <option value="0">Positif (Sangat Mudah/Baik = Nilai Tertinggi 6)</option>
                    </select>
                </div>

                <div style="grid-column: 1 / -1;">
                    <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Teks Pertanyaan</label>
                    <input type="text" name="pertanyaan" class="form-ctrl" style="width:100%;" placeholder="Ketik kalimat pertanyaan baru..." required>
                </div>

                <div>
                    <button type="submit" class="btn-green">+ Tambah Pertanyaan</button>
                </div>
            </form>
        </div>

        <div class="skm-card" style="overflow-x: auto;">
            <h3 style="margin-bottom: 12px; color: #0F766E;">Daftar Pertanyaan Kualitas Pelayanan Publik (Skala 1–4)</h3>
            <table class="tbl-ikm">
                <thead>
                    <tr>
                        <th class="num" style="width:50px;">No</th>
                        <th class="num" style="width:90px;">Unsur</th>
                        <th>Pertanyaan</th>
                        <th class="num" style="width:100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $n1 = 1; while ($sp = $soal_pelayanan_aktif->fetch_assoc()): ?>
                        <tr>
                            <td class="num"><?= $n1++; ?></td>
                            <td class="num"><strong><?= htmlspecialchars($sp['unsur']); ?></strong></td>
                            <td><?= htmlspecialchars($sp['pertanyaan']); ?></td>
                            <td class="num">
                                <form method="POST" onsubmit="return confirm('Hapus pertanyaan ini dari form?');">
                                    <input type="hidden" name="aksi_soal" value="hapus">
                                    <input type="hidden" name="id_pertanyaan" value="<?= $sp['id_pertanyaan']; ?>">
                                    <button type="submit" class="btn-red">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="skm-card" style="overflow-x: auto;">
            <h3 style="margin-bottom: 12px; color: #1E40AF;">Daftar Pertanyaan Survei Persepsi Korupsi (Skala 1–6)</h3>
            <table class="tbl-ikm">
                <thead>
                    <tr>
                        <th class="num" style="width:50px;">No</th>
                        <th>Pertanyaan</th>
                        <th class="num" style="width:140px;">Arah Skor</th>
                        <th class="num" style="width:100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $n2 = 1; while ($sk = $soal_korupsi_aktif->fetch_assoc()): ?>
                        <tr>
                            <td class="num"><?= $n2++; ?></td>
                            <td><?= htmlspecialchars($sk['pertanyaan']); ?></td>
                            <td class="num"><?= ((int)$sk['is_reverse'] === 1) ? 'Terbalik (6→1)' : 'Normal (1→6)'; ?></td>
                            <td class="num">
                                <form method="POST" onsubmit="return confirm('Hapus pertanyaan ini dari form?');">
                                    <input type="hidden" name="aksi_soal" value="hapus">
                                    <input type="hidden" name="id_pertanyaan" value="<?= $sk['id_pertanyaan']; ?>">
                                    <button type="submit" class="btn-red">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function bukaTab(idTab, btn) {
    document.querySelectorAll('.tab-pane').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.skm-tab-btn').forEach(el => el.classList.remove('active'));
    document.getElementById(idTab).classList.add('active');
    btn.classList.add('active');

    const exportGroup = document.getElementById('globalExportGroup');
    if (exportGroup) {
        exportGroup.style.display = (idTab === 'tab-soal') ? 'none' : 'flex';
    }
}

function aturFormSoal() {
    const kat = document.getElementById('pilihKatSurvei').value;
    document.getElementById('boxUnsur').style.display = (kat === 'pelayanan') ? 'block' : 'none';
    document.getElementById('boxOpsiKorupsi').style.display = (kat === 'korupsi') ? 'block' : 'none';
    document.getElementById('boxReverse').style.display = (kat === 'korupsi') ? 'block' : 'none';
}
</script>

<?php include 'includes/footer.php'; ?>