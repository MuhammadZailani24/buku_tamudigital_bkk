<?php
// proses_kuesioner.php
date_default_timezone_set('Asia/Makassar');
require_once 'config/database.php';
require_once 'config/wilker.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$wilker = bkk_wilker($_POST['wilker'] ?? '');
if ($wilker === '') {
    http_response_code(400);
    exit("<script>alert('Pilih wilayah kerja yang valid.'); history.back();</script>");
}
$email         = isset($_POST['email']) ? trim($_POST['email']) : '';
$no_hp         = isset($_POST['no_hp']) ? trim($_POST['no_hp']) : '';
$jenis_layanan = isset($_POST['jenis_layanan']) ? trim($_POST['jenis_layanan']) : '';
$nama          = isset($_POST['nama']) ? trim($_POST['nama']) : '';
$umur          = isset($_POST['umur']) ? (int)$_POST['umur'] : 0;
$jenis_kelamin = isset($_POST['jenis_kelamin']) ? trim($_POST['jenis_kelamin']) : '';
$masukan       = isset($_POST['masukan']) ? trim($_POST['masukan']) : '';

$pekerjaan_pilihan = isset($_POST['pekerjaan_pilihan']) ? trim($_POST['pekerjaan_pilihan']) : '';
$pekerjaan_lainnya = isset($_POST['pekerjaan_lainnya']) ? trim($_POST['pekerjaan_lainnya']) : '';
$pekerjaan = ($pekerjaan_pilihan === 'Lainnya' && $pekerjaan_lainnya !== '') ? $pekerjaan_lainnya : $pekerjaan_pilihan;

$jawaban = isset($_POST['jawaban']) && is_array($_POST['jawaban']) ? $_POST['jawaban'] : [];

if (empty($nama) || empty($jawaban) || !filter_var($email, FILTER_VALIDATE_EMAIL) || $no_hp === '' || $jenis_layanan === '' || $umur < 10 || $umur > 110 || $jenis_kelamin === '' || $pekerjaan === '' || $masukan === '') {
    echo "<script>alert('Data tidak lengkap! Pastikan semua pertanyaan telah diisi.'); history.back();</script>";
    exit;
}

// Ambil master pertanyaan untuk mengetahui kategori, unsur, dan apakah is_reverse
$master_soal = [];
$q_soal = $conn->query("SELECT id_pertanyaan, kategori_survei, unsur, is_reverse FROM kuesioner_pertanyaan WHERE is_active = 1");
while ($s = $q_soal->fetch_assoc()) {
    $master_soal[(int)$s['id_pertanyaan']] = $s;
}

// Pastikan semua soal aktif dijawab dengan skor dalam rentang yang berlaku.
foreach ($master_soal as $id => $info) {
    $max = $info['kategori_survei'] === 'korupsi' ? 6 : 4;
    $score = filter_var($jawaban[$id] ?? null, FILTER_VALIDATE_INT);
    if ($score === false || $score < 1 || $score > $max) {
        http_response_code(400);
        exit("<script>alert('Lengkapi semua jawaban kuesioner dengan benar.'); history.back();</script>");
    }
}

$conn->begin_transaction();
try {
// Simpan data responden
$waktu_isi = date('Y-m-d H:i:s');
$stmt_resp = $conn->prepare("INSERT INTO kuesioner_responden (waktu_isi, wilker, email, no_hp, jenis_layanan, nama, umur, jenis_kelamin, pekerjaan, masukan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt_resp->bind_param("ssssssisss", $waktu_isi, $wilker, $email, $no_hp, $jenis_layanan, $nama, $umur, $jenis_kelamin, $pekerjaan, $masukan);

if ($stmt_resp->execute()) {
    $id_responden = $stmt_resp->insert_id;
    $stmt_resp->close();

    // Simpan setiap jawaban dengan skor bersih (reverse otomatis jika soal korupsi negatif)
    $stmt_jwb = $conn->prepare("INSERT INTO kuesioner_jawaban (id_responden, id_pertanyaan, kategori_survei, unsur, skor) VALUES (?, ?, ?, ?, ?)");
    foreach ($master_soal as $id_p => $info) {
        $nilai_raw = (int)$jawaban[$id_p];

        $info = $master_soal[$id_p];
        $kat  = $info['kategori_survei'];
        $unsur = $info['unsur'];

        if ($kat === 'korupsi') {
            $nilai_raw = max(1, min(6, $nilai_raw));
            $skor_bersih = ((int)$info['is_reverse'] === 1) ? (7 - $nilai_raw) : $nilai_raw;
        } else {
            $skor_bersih = max(1, min(4, $nilai_raw));
        }

        $stmt_jwb->bind_param("iissi", $id_responden, $id_p, $kat, $unsur, $skor_bersih);
        if (!$stmt_jwb->execute()) { throw new RuntimeException("Gagal menyimpan jawaban"); }
    }
    $stmt_jwb->close();
} else {
    throw new RuntimeException("Gagal menyimpan responden");
}
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log($e->getMessage());
    http_response_code(500);
    exit("<script>alert('Survei gagal disimpan. Silakan coba lagi.'); history.back();</script>");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terima Kasih - Survei Kepuasan Masyarakat</title>
    <link rel="stylesheet" href="assets/css/style-tamu.css">
</head>
<body style="background-image: linear-gradient(rgba(0,0,0,.45), rgba(0,0,0,.45)), url('<?= bkk_background($wilker); ?>');">
    <div class="welcome-container" style="max-width: 520px; padding: 45px 35px;">
        <div style="width: 76px; height: 76px; border-radius: 50%; background: #DCFCE7; color: #16A34A; display: flex; align-items: center; justify-content: center; font-size: 38px; margin-bottom: 18px;">
            ✓
        </div>
        <h1 style="color: #065F46; font-size: 24px;">SURVEI BERHASIL DIKIRIM</h1>
        <p class="subtitle" style="margin-bottom: 18px; line-height: 1.6;">
            Terima kasih, <strong><?= htmlspecialchars($nama); ?></strong>.<br>
            Penilaian dan masukan Anda untuk layanan <strong><?= htmlspecialchars($wilker); ?></strong> sangat berarti bagi peningkatan kualitas pelayanan kami.
        </p>

        <a href="index.php" class="btn-primary" style="background: linear-gradient(135deg, #059669 0%, #047857 100%); box-shadow: 0 10px 20px rgba(5, 150, 105, 0.3);">
            ← Kembali ke Halaman Awal
        </a>
    </div>
</body>
</html>