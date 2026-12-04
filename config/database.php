<?php
// config/database.php
require_once __DIR__ . '/wilker.php';

$host = 'localhost'; 
$user = 'root';      
$pass = '';          
$db   = 'db_buku_tamu'; 

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

// ==========================================================
// 1. AUTO-PATCH: Kolom Wilker di Tabel Kunjungan
// ==========================================================
$check_wilker = $conn->query("SHOW COLUMNS FROM kunjungan LIKE 'wilker'");
if ($check_wilker && $check_wilker->num_rows == 0) {
    $conn->query("ALTER TABLE kunjungan ADD wilker VARCHAR(150) NOT NULL DEFAULT 'BKK Induk Banjarmasin' AFTER waktu_masuk");
}

// ==========================================================
// 2. AUTO-PATCH: Tabel User Admin & Role (RBAC)
// ==========================================================
$check_users = $conn->query("SHOW TABLES LIKE 'admin_users'");
if ($check_users && $check_users->num_rows == 0) {
    $sql_create = "CREATE TABLE admin_users (
        id_admin INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('super_admin', 'admin_wilker') NOT NULL,
        wilker VARCHAR(150) NULL
    )";
    
    if ($conn->query($sql_create)) {
        $conn->query("INSERT INTO admin_users (username, password, role, wilker) VALUES 
            ('superadmin', md5('super123'), 'super_admin', 'Semua Wilker'),
            ('admin_induk', md5('induk123'), 'admin_wilker', 'BKK Induk Banjarmasin'),
            ('admin_bandara', md5('bandara123'), 'admin_wilker', 'Bandara Syamsudin Noor'),
            ('admin_kintap', md5('kintap123'), 'admin_wilker', 'Kintap'),
            ('admin_sungaiputing', md5('sungai123'), 'admin_wilker', 'Sungai Puting'),
            ('admin_satui', md5('satui123'), 'admin_wilker', 'Satui'),
            ('admin_kotabaru', md5('kotabaru123'), 'admin_wilker', 'Kotabaru'),
            ('admin_batulicin', md5('batulicin123'), 'admin_wilker', 'Batulicin')
        ");
    }
}

// ==========================================================
// 3. AUTO-PATCH: Sistem Kuesioner SKM & Persepsi Korupsi
// ==========================================================
$check_kuesioner = $conn->query("SHOW TABLES LIKE 'kuesioner_pertanyaan'");
if ($check_kuesioner && $check_kuesioner->num_rows == 0) {
    // Tabel Pertanyaan Dinamis
    $conn->query("CREATE TABLE kuesioner_pertanyaan (
        id_pertanyaan INT AUTO_INCREMENT PRIMARY KEY,
        kategori_survei ENUM('korupsi', 'pelayanan') NOT NULL,
        unsur VARCHAR(10) NULL,
        pertanyaan TEXT NOT NULL,
        tipe_opsi VARCHAR(30) NOT NULL DEFAULT 'setuju_4',
        is_reverse TINYINT(1) NOT NULL DEFAULT 0,
        urutan INT NOT NULL DEFAULT 1,
        is_active TINYINT(1) NOT NULL DEFAULT 1
    )");

    // Tabel Data Responden
    $conn->query("CREATE TABLE kuesioner_responden (
        id_responden INT AUTO_INCREMENT PRIMARY KEY,
        waktu_isi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        wilker VARCHAR(150) NOT NULL,
        email VARCHAR(150) NOT NULL,
        no_hp VARCHAR(30) NOT NULL,
        jenis_layanan VARCHAR(255) NOT NULL,
        nama VARCHAR(150) NOT NULL,
        umur INT NOT NULL,
        jenis_kelamin VARCHAR(20) NOT NULL,
        pekerjaan VARCHAR(100) NOT NULL,
        masukan TEXT NOT NULL
    )");

    // Tabel Jawaban per Butir Soal (skor selalu tersimpan dalam nilai bersih)
    $conn->query("CREATE TABLE kuesioner_jawaban (
        id_jawaban INT AUTO_INCREMENT PRIMARY KEY,
        id_responden INT NOT NULL,
        id_pertanyaan INT NOT NULL,
        kategori_survei ENUM('korupsi', 'pelayanan') NOT NULL,
        unsur VARCHAR(10) NULL,
        skor INT NOT NULL,
        INDEX idx_resp (id_responden),
        INDEX idx_kat (kategori_survei, unsur)
    )");

    // Isi 10 Pertanyaan Survei Persepsi Korupsi (Skala 1-6)
    $pertanyaan_awal = [
        // Persepsi Korupsi (is_reverse = 1 artinya Tidak Pernah = 6, Selalu = 1)
        ['korupsi', NULL, 'Apakah Anda pernah melihat/menemui petugas yang menerima imbalan uang/barang sebelum/setelah memberikan pelayanan? (Petugas menerima pemberian dalam bentuk uang/barang sebagai suap, sogokan maupun ucapan terima kasih atas layanan yang telah diberikan kepada pelanggan)', 'frekuensi_6', 1, 1],
        ['korupsi', NULL, 'Apakah Anda pernah mengeluarkan biaya tambahan di luar yang telah ditetapkan dalam tarif (PP No. 64/2019) untuk mendapatkan pelayanan? (contoh : membayar sejumlah uang tambahan untuk mendapatkan pelayanan vaksinasi internasional)', 'frekuensi_6', 1, 2],
        ['korupsi', NULL, 'Apakah Anda pernah melihat/menemui/memakai jasa calo dalam pelayanan?', 'frekuensi_6', 1, 3],
        ['korupsi', NULL, 'Apakah Anda pernah melihat perilaku petugas yang membeda-bedakan pelayanan terhadap pengguna layanan satu dengan yang lainnya (diskriminasi)? (contoh : mendahulukan pelayanan kepada saudara/teman, pilih-pilih dalam melayani pelanggan)', 'frekuensi_6', 1, 4],
        ['korupsi', NULL, 'Apakah Anda pernah melihat/menemui petugas yang melakukan pungutan liar (meminta biaya di luar tarif resmi yang diatur dalam PP No. 64/2019)?', 'frekuensi_6', 1, 5],
        ['korupsi', NULL, 'Apakah informasi terkait pelayanan (alur, prosedur, ketersediaan fasilitas dan layanan, biaya, waktu) dapat diperoleh/dilihat/ditemukan dengan mudah?', 'mudah_6', 0, 6],
        ['korupsi', NULL, 'Apakah Anda pernah melihat/menemui petugas yang memberikan pelayanan tidak sesuai dengan yang semestinya (diluar jenis pelayanan)? (contoh : pembayaran seharusnya melalui bank namun dibayarkan langsung kepada petugas pelayanan, petugas memberikan vaksinasi di luar layanan yang seharusnya)', 'frekuensi_6', 1, 7],
        ['korupsi', NULL, 'Apakah layanan permintaan informasi dan penyampaian pengaduan/keluhan/kritik dan saran (kotak saran, CS, kanal pengaduan, dll) mudah ditemukan?', 'mudah_6', 0, 8],
        ['korupsi', NULL, 'Bagaimana layanan petugas dalam menanggapi permintaan informasi dan pengaduan/keluhan/kritik dan saran yang disampaikan pelanggan?', 'baik_6', 0, 9],
        ['korupsi', NULL, 'Apakah terdapat penyampaian informasi tentang sikap anti korupsi di lingkungan pelayanan? (contoh : himbauan/permintaan petugas untuk tidak memberikan imbalan, sticker menolak pemberian, poster dilarang menyuap petugas, dll)', 'ada_6', 0, 10],

        // Survei Persepsi Kualitas Pelayanan Publik (20 Soal -> U1 s.d. U9, Skala 1-4)
        ['pelayanan', 'U2', 'Informasi tentang langkah-langkah pelayanan mudah didapat', 'setuju_4', 0, 1],
        ['pelayanan', 'U2', 'Tahapan/langkah-langkah pelayanan sederhana, jelas dan mudah dipahami', 'setuju_4', 0, 2],
        ['pelayanan', 'U6', 'Petugas pelayanan sigap dan cekatan', 'setuju_4', 0, 3],
        ['pelayanan', 'U3', 'Jadwal pelayanan sesuai dengan waktu yang ditetapkan (jam pelayanan)', 'setuju_4', 0, 4],
        ['pelayanan', 'U3', 'Penyelesaian pelayanan sesuai dengan waktu yang ditetapkan (waktu proses pelayanan)', 'setuju_4', 0, 5],
        ['pelayanan', 'U7', 'Petugas pelayanan selalu melayani dan berada di tempat', 'setuju_4', 0, 6],
        ['pelayanan', 'U1', 'Persyaratan pelayanan telah disampaikan secara terbuka, jelas, dan mudah dipenuhi serta ditanggapi secara baik', 'setuju_4', 0, 7],
        ['pelayanan', 'U1', 'Dokumen persyaratan yang diminta sesuai dengan persyaratan pelayanan yang disampaikan', 'setuju_4', 0, 8],
        ['pelayanan', 'U5', 'Informasi tentang jenis layanan disampaikan secara jelas dan mudah dipahami', 'setuju_4', 0, 9],
        ['pelayanan', 'U5', 'Pelayanan yang diberikan sesuai dengan kebutuhan pengguna layanan dan ketentuan', 'setuju_4', 0, 10],
        ['pelayanan', 'U4', 'Informasi tentang biaya pelayanan (bayar atau gratis) terbuka dan jelas', 'setuju_4', 0, 11],
        ['pelayanan', 'U4', 'Pelanggan membayar biaya pelayanan atau gratis sesuai dengan yang ditetapkan', 'setuju_4', 0, 12],
        ['pelayanan', 'U9', 'Sarana dan prasarana pelayanan bersih, rapi, nyaman, dan layak digunakan', 'setuju_4', 0, 13],
        ['pelayanan', 'U8', 'Sarana pengaduan/keluhan pelayanan masyarakat tersedia dan mudah ditemukan', 'setuju_4', 0, 14],
        ['pelayanan', 'U8', 'Sarana pengaduan/keluhan pelayanan masyarakat dilengkapi dengan kertas dan alat tulis', 'setuju_4', 0, 15],
        ['pelayanan', 'U8', 'Tata cara pengaduan dan penanggung jawab penanganan pengaduan diinformasikan secara jelas', 'setuju_4', 0, 16],
        ['pelayanan', 'U8', 'Hasil Penanganan Pengaduan diinformasikan melalui media informasi yang tersedia (website, papan pengumuman, poster, dll)', 'setuju_4', 0, 17],
        ['pelayanan', 'U6', 'Petugas pelayanan memiliki keterampilan dan keahlian yang memadai', 'setuju_4', 0, 18],
        ['pelayanan', 'U7', 'Petugas pelayanan berpakaian rapi dan lengkap dengan atribut', 'setuju_4', 0, 19],
        ['pelayanan', 'U7', 'Petugas pelayanan bersikap ramah dan sopan', 'setuju_4', 0, 20]
    ];

    $stmt = $conn->prepare("INSERT INTO kuesioner_pertanyaan (kategori_survei, unsur, pertanyaan, tipe_opsi, is_reverse, urutan) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($pertanyaan_awal as $p) {
        $stmt->bind_param("ssssii", $p[0], $p[1], $p[2], $p[3], $p[4], $p[5]);
        $stmt->execute();
    }
    $stmt->close();
}
// Profil admin: patch aditif, login yang sudah ada tetap berlaku.
$check_nama_admin = $conn->query("SHOW COLUMNS FROM admin_users LIKE 'nama_admin'");
if ($check_nama_admin && $check_nama_admin->num_rows === 0) {
    $conn->query("ALTER TABLE admin_users ADD nama_admin VARCHAR(150) NULL AFTER username");
}

// Kompatibilitas database lama: kolom lokasi responden (tanpa mengubah data yang sudah ada).
$check_resp_wilker = $conn->query("SHOW COLUMNS FROM kuesioner_responden LIKE 'wilker'");
if ($check_resp_wilker && $check_resp_wilker->num_rows === 0) {
    $conn->query("ALTER TABLE kuesioner_responden ADD wilker VARCHAR(150) NOT NULL DEFAULT 'BKK Induk Banjarmasin' AFTER waktu_isi");
}
?>