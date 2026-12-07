BUKU TAMU & SURVEI DIGITAL BKK KELAS I BANJARMASIN
Update v2.1.0 — 4 Desember 2026

ALUR BARU
- index.php langsung menampilkan Isi Buku Tamu dan Isi Kuesioner (SKM).
- Kedua formulir mewajibkan pilihan wilayah kerja: Induk Banjarmasin, Bandara
  Syamsudin Noor, Kintap, Sungai Puting, Satui, Kotabaru, Batulicin.
- Foto latar mengikuti wilker secara langsung tanpa reload; entri tidak hilang.
- Data disimpan menggunakan nama wilker yang sama dengan database lama.
- welcome.php tetap tersedia, mengarahkan tautan lama ke halaman awal baru.
- Admin dapat keluar dan kembali ke halaman awal baru.
- Super Admin dapat memfilter Dashboard, Kunjungan, Laporan dan Kuesioner.
  Admin Wilker tetap hanya melihat data wilayah akun masing-masing.
- Pengelolaan akun dan pengaturan profil menggunakan admin_users, yaitu tabel
  yang dipakai untuk login. Akun lama (MD5) tetap bisa digunakan; akun/password
  baru menggunakan password_hash. Hanya Super Admin mengelola daftar akun.
- Export Excel/PDF dan penghitungan SKM/SPAK tetap menggunakan filter wilayah.

PEMASANGAN UNTUK APLIKASI YANG SUDAH BERJALAN
1. Backup folder aplikasi, khususnya assets/uploads, uploads, config/database.php,
   serta ekspor database db_buku_tamu dari phpMyAdmin.
2. Ekstrak ZIP. Salin/merge isi BUKU_TAMU_BKK ke folder aplikasi lama, jangan
   menghapus file/foto unggahan yang sudah ada. File ZIP berisi aset dan vendor
   asli. Pertahankan konfigurasi koneksi database server yang digunakan sebelumnya
   (host, user, pass, nama database) di config/database.php versi BARU.
3. Bila sebelumnya token Fonnte sudah diisi, pindahkan ke proses_simpan.php baru.
   Kirim WhatsApp dilewati jika token masih placeholder atau cURL tidak tersedia.
4. Buka index.php dan halaman login admin. Auto-patch berjalan saat database
   pertama diakses, sehingga tidak perlu impor ulang SQL atau menjalankan
   ALTER TABLE secara manual. Akun DB perlu izin ALTER bila kolom belum ada.
5. Buka melalui HTTPS atau localhost agar fitur kamera bisa digunakan.

DATABASE
- File SQL yang dilampirkan sudah memiliki wilker pada kunjungan dan
  kuesioner_responden. Data lama tidak perlu dipindah atau dihapus.
- Auto-patch tetap memeriksa kolom wilker kunjungan dan tabel survei/admin.
  Ditambahkan pemeriksaan kolom wilker responden jika versi DB lebih lama.
- Auto-patch menambah kolom nullable nama_admin pada admin_users apabila belum
  ada. Username menjadi nama tampil sementara jika belum ada nama profil.
  Tidak ada DROP/TRUNCATE pada patch dan patch aman dijalankan berulang normal.
- Tidak perlu impor ulang file db_buku_tamu.sql pada instalasi yang sudah aktif.
  Untuk instalasi baru, impor dump asli yang Anda punya terlebih dahulu.

CATATAN FOTO
- Enam foto kantor asli dipertahankan. Pada arsip asal, kantor_kotabaru.webp
  tidak ada, sehingga Kotabaru tetap menggunakan foto umum bg_luar.webp
  sebagaimana fallback pada versi sebelumnya. Jika foto Kotabaru tersedia,
  cukup simpan sebagai assets/images/kantor_kotabaru.webp; aplikasi otomatis
  menggunakan foto itu tanpa perubahan kode.

CHECKLIST PENGUJIAN DI SERVER
- Halaman utama hanya memiliki 2 pilihan layanan dan akses Login Admin.
- Form tamu: ubah setiap pilihan wilayah, periksa foto, isi data, ambil foto
  kamera, simpan, periksa data pada admin dan file foto pada assets/uploads.
- Survei: ubah setiap pilihan wilayah, isi seluruh pertanyaan, kirim, periksa
  responden dan hasil SKM/SPAK di wilayah yang dipilih.
- Coba kirim tanpa wilker, pastikan tidak tersimpan.
- Login Super Admin, ubah setiap filter wilayah; cocokkan daftar, statistik,
  laporan, ekspor, dan hasil survei.
- Login Admin Wilker, pastikan hanya data wilayahnya yang tampil meskipun URL
  diubah dengan parameter wilayah lain. Uji logout kembali ke halaman utama.
- Pastikan pengguna baru dapat login sesuai perannya dan password bisa diubah.

PENGUJIAN
- node tests/test_wilker.js: lulus (7 pilihan, perubahan foto dan nama).
- Pemeriksaan statis alur dua menu, validasi wilker, schema dump SQL: lulus.
- php tests/test_wilker.php: tersedia untuk dijalankan pada server.
- PHP lint: find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;
- Uji integrasi PHP/MySQL/kamera belum dilakukan karena runtime PHP dan MySQL
  tidak tersedia di lingkungan pengerjaan. Jalankan checklist sebelum produksi.

UPDATE v2.1.1 — Tampilan Login Admin
- Redesain login admin responsif, tema hijau-teal, foto kantor, ikon input,
  dan tombol tampil/sembunyikan password. Tidak ada perubahan database/login.
- Jika sudah menggunakan v2.1.0, cukup salin admin/login.php versi terbaru.

UPDATE v2.1.2 — Rentang Waktu PDF & Excel (7 Desember 2026)
- Rekap Buku Tamu dan Kuesioner/SKM: pilih Harian, Satu Bulan, Tahunan,
  Rentang Tanggal, Rentang Bulan, atau Semua Waktu.
- Rentang Bulan mencakup seluruh bulan awal dan bulan akhir, termasuk lintas
  tahun. Contoh November 2026 s.d. Februari 2027 = 1 November hingga
  28 Februari (inklusif).
- Rentang Tanggal mencakup seluruh tanggal akhir; rentang satu hari juga bisa.
- Klik Cari Data/Terapkan Filter untuk memperbarui tabel. Tombol PDF/Excel
  langsung memakai pilihan saat ini, walaupun belum klik Cari Data.
- Periode dicantumkan pada dokumen. Filter wilker/kategori dan peran admin
  tetap berlaku; hasil IKM/IPK dan daftar responden memakai periode yang sama.
  Tabel responden di layar tetap dibatasi 100 entri; export semua entri terfilter.
- Tidak ada perubahan database. Untuk v2.1.1, ekstrak patch v2.1.2 dan
  salin/merge folder admin, assets dan config ke folder aplikasi.
- Jika rentang terbalik/kosong/tidak valid, permintaan ditolak.
- Uji JavaScript dan pemeriksaan statis endpoint lulus.
- Uji PHP tersedia: php tests/test_periode_laporan.php.
  Jalankan uji tersebut serta coba export PDF/Excel pada server karena PHP/MySQL
  tidak tersedia di lingkungan pengerjaan. Untuk PDF, pilih Simpan sebagai PDF
  dari dialog cetak browser seperti sebelumnya.
