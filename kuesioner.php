<?php
// kuesioner.php
require_once 'config/database.php';

require_once __DIR__ . '/config/wilker.php';
$wilker_raw = bkk_wilker($_GET['wilker'] ?? '');
$wilker = htmlspecialchars($wilker_raw ?: 'Pilih wilayah kerja', ENT_QUOTES, 'UTF-8');
$bg_image = bkk_background($wilker_raw);

// Ambil pertanyaan aktif dari database
$q_korupsi   = $conn->query("SELECT * FROM kuesioner_pertanyaan WHERE kategori_survei = 'korupsi' AND is_active = 1 ORDER BY urutan ASC, id_pertanyaan ASC");
$q_pelayanan = $conn->query("SELECT * FROM kuesioner_pertanyaan WHERE kategori_survei = 'pelayanan' AND is_active = 1 ORDER BY urutan ASC, id_pertanyaan ASC");

function getOpsiSkala6($tipe) {
    switch ($tipe) {
        case 'mudah_6':
            return [1 => 'Sangat Tidak Mudah', 2 => 'Tidak Mudah', 3 => 'Kurang Mudah', 4 => 'Cukup Mudah', 5 => 'Mudah', 6 => 'Sangat Mudah'];
        case 'baik_6':
            return [1 => 'Sangat Tidak Baik', 2 => 'Tidak Baik', 3 => 'Kurang Baik', 4 => 'Cukup Baik', 5 => 'Baik', 6 => 'Sangat Baik'];
        case 'ada_6':
            return [1 => 'Tidak Ada', 2 => 'Sangat Sedikit', 3 => 'Sedikit', 4 => 'Cukup Banyak', 5 => 'Banyak', 6 => 'Sangat Banyak'];
        case 'frekuensi_6':
        default:
            return [1 => 'Tidak Pernah', 2 => 'Jarang', 3 => 'Kadang-Kadang', 4 => 'Sering', 5 => 'Sangat Sering', 6 => 'Selalu'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Survei Kepuasan Masyarakat - <?= $wilker; ?></title>
    <link rel="stylesheet" href="assets/css/style-tamu.css">
    <style>
        body.form-body {
            background-image: linear-gradient(rgba(0, 0, 0, 0.45), rgba(0, 0, 0, 0.45)), url('<?= $bg_image; ?>');
        }
        .survey-wrapper {
            background-color: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(15px);
            width: 100%;
            max-width: 820px;
            border-radius: 20px;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.2);
            padding: 32px;
            margin: 0 auto 40px;
            border-top: 8px solid #0F766E;
        }
        .survey-intro {
            background: #F0FDFA;
            border: 1px solid #CCFBF1;
            border-radius: 14px;
            padding: 20px 24px;
            margin-bottom: 24px;
        }
        .survey-intro h1 {
            font-size: 21px;
            color: #115E59;
            margin-bottom: 12px;
            line-height: 1.35;
        }
        .survey-intro ol {
            padding-left: 20px;
            color: #334155;
            font-size: 13.5px;
            line-height: 1.65;
        }
        .survey-intro ol li { margin-bottom: 4px; }
        .req-note {
            color: #DC2626;
            font-size: 12.5px;
            font-weight: 600;
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px dashed #99F6E4;
        }
        .section-banner {
            background: linear-gradient(135deg, #0F766E 0%, #115E59 100%);
            color: #FFFFFF;
            padding: 13px 20px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            margin: 28px 0 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .q-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 16px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        }
        .q-label {
            display: block;
            font-size: 14.5px;
            font-weight: 600;
            color: #0F172A;
            margin-bottom: 14px;
            line-height: 1.5;
        }
        .q-label .star { color: #DC2626; }
        .radio-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .radio-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: #334155;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #F1F5F9;
            background: #F8FAFC;
            transition: all 0.2s ease;
        }
        .radio-item:hover:not(.locked-disabled) {
            background: #F0FDFA;
            border-color: #5EEAD4;
        }
        .radio-item input[type="radio"] {
            width: 17px;
            height: 17px;
            accent-color: #0F766E;
            cursor: pointer;
        }
        /* Style khusus Lokasi Terkunci */
        .radio-item.locked-active {
            background: #ECFDF5;
            border: 1.5px solid #10B981;
            color: #065F46;
            font-weight: 700;
        }
        .radio-item.locked-disabled {
            opacity: 0.45;
            cursor: not-allowed;
            background: #F1F5F9;
        }
        .lock-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11.5px;
            background: #D1FAE5;
            color: #065F46;
            padding: 4px 10px;
            border-radius: 999px;
            font-weight: 700;
            margin-left: auto;
        }

        /* Skala Linear 1-4 (Likert) */
        .likert-scale {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: #F8FAFC;
            padding: 16px 20px;
            border-radius: 12px;
            border: 1px solid #E2E8F0;
        }
        .likert-end {
            font-size: 12.5px;
            font-weight: 700;
            color: #475569;
            max-width: 95px;
            text-align: center;
        }
        .likert-options {
            display: flex;
            gap: 24px;
            justify-content: center;
            flex: 1;
        }
        .likert-opt {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
            color: #1E293B;
        }
        .likert-opt input[type="radio"] {
            width: 22px;
            height: 22px;
            accent-color: #0F766E;
            cursor: pointer;
        }
        .text-input-line {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            font-size: 14px;
            background: #F8FAFC;
            outline: none;
        }
        .text-input-line:focus {
            border-color: #0F766E;
            background: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15);
        }
        @media (max-width: 600px) {
            .survey-wrapper { padding: 20px 16px; }
            .likert-scale { flex-direction: column; gap: 12px; }
            .likert-options { gap: 18px; width: 100%; justify-content: space-around; }
        }
    </style>
</head>
<body class="form-body">
    <div class="survey-wrapper">
        <div class="form-header">
            <div class="logo-title">
                <img src="assets/images/logo_bkk.webp" alt="Logo Kantor" style="width: 40px; height: 40px; object-fit: contain;">
                <div>
                    <h2 style="margin: 0; color: #0F766E;">KUESIONER SKM & SPAK</h2>
                    <span style="font-size: 12px; color: #64748B; font-weight: bold;"><span id="wilkerAktif" aria-live="polite"><?= $wilker; ?></span></span>
                </div>
            </div>
            <a href="index.php" class="btn-back">← Kembali</a>
        </div>

        <div class="survey-intro">
            <h1>Survei Kepuasan Masyarakat Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</h1>
            <ol>
                <li>Tujuan survei ini adalah untuk memperoleh gambaran secara obyektif mengenai persepsi korupsi dan kualitas pelayanan masyarakat.</li>
                <li>Nilai yang diberikan oleh masyarakat diharapkan sebagai nilai yang dapat dipertanggungjawabkan.</li>
                <li>Hasil survei ini akan digunakan sebagai penilaian terhadap pelayanan publik yang sangat bermanfaat bagi pemerintah maupun masyarakat.</li>
                <li>Keterangan nilai yang diberikan bersifat terbuka dan tidak dirahasiakan.</li>
                <li>Survei ini tidak ada hubungannya dengan pajak ataupun politik.</li>
            </ol>
            <div class="req-note">* Menunjukkan pertanyaan yang wajib diisi</div>
        </div>

        <form action="proses_kuesioner.php" method="POST" id="formKuesioner">


            <!-- ========================================== -->
            <!-- BAGIAN 1: DATA RESPONDEN                   -->
            <!-- ========================================== -->
            <div class="section-banner">
                <span>Data Responden</span>
                <span style="font-size: 12px; font-weight: 500; opacity: 0.9;">Bagian 1 dari 4</span>
            </div>

            <div class="q-card wilker-field">
                <label class="q-label" for="pilihWilker">Wilayah Kerja / Lokasi Pelayanan <span class="star">*</span></label>
                <select id="pilihWilker" name="wilker" required>
                    <option value="" <?= $wilker_raw === '' ? 'selected' : ''; ?> disabled>-- Pilih Wilayah Kerja --</option>
                    <?php bkk_wilker_options($wilker_raw, true); ?>
                </select>
                <small>Pilih lokasi pelayanan yang Anda nilai.</small>
            </div>

            <div class="q-card">
                <label class="q-label">Email <span class="star">*</span></label>
                <input type="email" name="email" class="text-input-line" placeholder="contoh: nama@gmail.com" required>
            </div>

            <div class="q-card">
                <label class="q-label">Nomor Handphone <span class="star">*</span></label>
                <input type="number" name="no_hp" class="text-input-line" placeholder="Contoh: 081234567890" required>
            </div>

            <div class="q-card">
                <label class="q-label">Jenis Layanan yang diterima <span class="star">*</span></label>
                <div class="radio-list">
                    <label class="radio-item"><input type="radio" name="jenis_layanan" value="Vaksinasi Internasional (Meningitis/Yellow Fever/Polio)" required> Vaksinasi Internasional (Meningitis/Yellow Fever/Polio)</label>
                    <label class="radio-item"><input type="radio" name="jenis_layanan" value="Dokumen Kesehatan Kapal (COP, SSCC, SSCEC, SP3K, PHQC, BUKES)"> Dokumen Kesehatan Kapal (COP, SSCC, SSCEC, SP3K, PHQC, BUKES)</label>
                    <label class="radio-item"><input type="radio" name="jenis_layanan" value="Penerbitan ICV Klinik/Rumah Sakit"> Penerbitan ICV Klinik/Rumah Sakit</label>
                    <label class="radio-item"><input type="radio" name="jenis_layanan" value="Pelayanan di Bandara (ijin angkut orang sakit, laik terbang, ijin angkut jenazah)"> Pelayanan di Bandara (ijin angkut orang sakit, laik terbang, ijin angkut jenazah)</label>
                </div>
            </div>

            <div class="q-card">
                <label class="q-label">Nama <span class="star">*</span></label>
                <input type="text" name="nama" class="text-input-line" placeholder="Ketik nama lengkap Anda" required>
            </div>

            <div class="q-card">
                <label class="q-label">Umur <span class="star">*</span></label>
                <input type="number" name="umur" min="10" max="110" class="text-input-line" placeholder="Contoh: 25" required>
            </div>

            <div class="q-card">
                <label class="q-label">Jenis Kelamin <span class="star">*</span></label>
                <div class="radio-list">
                    <label class="radio-item"><input type="radio" name="jenis_kelamin" value="Laki-Laki" required> Laki-Laki</label>
                    <label class="radio-item"><input type="radio" name="jenis_kelamin" value="Perempuan"> Perempuan</label>
                </div>
            </div>

            <div class="q-card">
                <label class="q-label">Pekerjaan <span class="star">*</span></label>
                <div class="radio-list">
                    <label class="radio-item"><input type="radio" name="pekerjaan_pilihan" value="PNS/TNI/POLRI" onclick="togglePekerjaanLain(false)" required> PNS/TNI/POLRI</label>
                    <label class="radio-item"><input type="radio" name="pekerjaan_pilihan" value="Wiraswasta" onclick="togglePekerjaanLain(false)"> Wiraswasta</label>
                    <label class="radio-item"><input type="radio" name="pekerjaan_pilihan" value="Pelajar/Mahasiswa" onclick="togglePekerjaanLain(false)"> Pelajar/Mahasiswa</label>
                    <label class="radio-item"><input type="radio" name="pekerjaan_pilihan" value="Pegawai BUMN/BUMD" onclick="togglePekerjaanLain(false)"> Pegawai BUMN/BUMD</label>
                    <label class="radio-item"><input type="radio" name="pekerjaan_pilihan" value="Pegawai Swasta" onclick="togglePekerjaanLain(false)"> Pegawai Swasta</label>
                    <label class="radio-item">
                        <input type="radio" name="pekerjaan_pilihan" value="Lainnya" id="radioPekerjaanLain" onclick="togglePekerjaanLain(true)">
                        <span>Yang lain:</span>
                        <input type="text" name="pekerjaan_lainnya" id="inputPekerjaanLain" class="text-input-line" placeholder="Sebutkan pekerjaan Anda..." style="padding: 8px 12px; margin-left: 6px; flex: 1;" disabled>
                    </label>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- BAGIAN 2: SURVEI PERSEPSI KORUPSI          -->
            <!-- ========================================== -->
            <div class="section-banner">
                <span>Survei Persepsi Korupsi</span>
                <span style="font-size: 12px; font-weight: 500; opacity: 0.9;">Bagian 2 dari 4</span>
            </div>

            <?php 
            $no_k = 1;
            if ($q_korupsi && $q_korupsi->num_rows > 0):
                while ($row = $q_korupsi->fetch_assoc()):
                    $opsi_list = getOpsiSkala6($row['tipe_opsi']);
            ?>
                <div class="q-card">
                    <label class="q-label"><?= $no_k++; ?>. <?= htmlspecialchars($row['pertanyaan']); ?> <span class="star">*</span></label>
                    <div class="radio-list">
                        <?php foreach ($opsi_list as $nilai_opsi => $teks_opsi): ?>
                            <label class="radio-item">
                                <input type="radio" name="jawaban[<?= $row['id_pertanyaan']; ?>]" value="<?= $nilai_opsi; ?>" required>
                                <span><?= $teks_opsi; ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endwhile; endif; ?>

            <!-- ========================================== -->
            <!-- BAGIAN 3: SURVEI KUALITAS PELAYANAN PUBLIK -->
            <!-- ========================================== -->
            <div class="section-banner">
                <span>Survei Persepsi Kualitas Pelayanan Publik</span>
                <span style="font-size: 12px; font-weight: 500; opacity: 0.9;">Bagian 3 dari 4</span>
            </div>

            <?php 
            $no_p = 1;
            if ($q_pelayanan && $q_pelayanan->num_rows > 0):
                while ($row = $q_pelayanan->fetch_assoc()):
            ?>
                <div class="q-card">
                    <label class="q-label"><?= $no_p++; ?>. <?= htmlspecialchars($row['pertanyaan']); ?> <span class="star">*</span></label>
                    <div class="likert-scale">
                        <span class="likert-end">Tidak Setuju</span>
                        <div class="likert-options">
                            <?php for ($s = 1; $s <= 4; $s++): ?>
                                <label class="likert-opt">
                                    <span><?= $s; ?></span>
                                    <input type="radio" name="jawaban[<?= $row['id_pertanyaan']; ?>]" value="<?= $s; ?>" required>
                                </label>
                            <?php endfor; ?>
                        </div>
                        <span class="likert-end">Sangat Setuju</span>
                    </div>
                </div>
            <?php endwhile; endif; ?>

            <!-- ========================================== -->
            <!-- BAGIAN 4: MASUKAN DAN KOMENTAR             -->
            <!-- ========================================== -->
            <div class="section-banner">
                <span>Masukan dan Komentar</span>
                <span style="font-size: 12px; font-weight: 500; opacity: 0.9;">Bagian 4 dari 4</span>
            </div>

            <div class="q-card">
                <label class="q-label">Silakan berikan masukan, saran, komentar, pertanyaan atau keluhan <span class="star">*</span></label>
                <textarea name="masukan" rows="4" class="text-input-line" placeholder="Jawaban Anda..." required></textarea>
            </div>

            <div class="form-footer">
                <button type="submit" class="btn-success" id="btnKirimSurvei">✓ KIRIM KUESIONER</button>
            </div>
        </form>
    </div>

    <script src="assets/js/wilker.js?v=2.1"></script>
    <script>
        function togglePekerjaanLain(isOther) {
            const inputLain = document.getElementById('inputPekerjaanLain');
            if (isOther) {
                inputLain.disabled = false;
                inputLain.required = true;
                inputLain.focus();
            } else {
                inputLain.disabled = true;
                inputLain.required = false;
                inputLain.value = '';
            }
        }

        document.getElementById('formKuesioner').addEventListener('submit', function() {
            const btn = document.getElementById('btnKirimSurvei');
            btn.innerHTML = '⏳ MENYIMPAN SURVEI...';
            btn.style.pointerEvents = 'none';
            btn.style.opacity = '0.7';
        });
    </script>
</body>
</html>