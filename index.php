<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layanan Digital - BKK Kelas I Banjarmasin</title>
    <link rel="stylesheet" href="assets/css/style-tamu.css">
    <style>
        body {
            background-image: linear-gradient(rgba(0, 0, 0, 0.45), rgba(0, 0, 0, 0.45)), url('assets/images/bg_luar.webp');
        }
        .welcome-container.dual-mode {
            max-width: 720px;
            padding: 42px 36px;
        }
        .action-cards-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            width: 100%;
            margin: 10px 0 24px;
        }
        .service-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 26px 20px;
            border-radius: 18px;
            text-decoration: none;
            transition: all 0.25s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        .service-card.card-tamu {
            background: linear-gradient(145deg, #EFF6FF 0%, #DBEAFE 100%);
            border-color: #93C5FD;
            color: #1E3A8A;
        }
        .service-card.card-tamu:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 28px rgba(37, 99, 235, 0.22);
            border-color: #2563EB;
        }
        .service-card.card-survei {
            background: linear-gradient(145deg, #ECFDF5 0%, #D1FAE5 100%);
            border-color: #6EE7B7;
            color: #065F46;
        }
        .service-card.card-survei:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 28px rgba(16, 185, 129, 0.22);
            border-color: #059669;
        }
        .service-card .card-badge-icon {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 14px;
            box-shadow: 0 6px 14px rgba(0,0,0,0.08);
        }
        .card-tamu .card-badge-icon {
            background: #2563EB;
            color: #FFFFFF;
        }
        .card-survei .card-badge-icon {
            background: #059669;
            color: #FFFFFF;
        }
        .service-card h3 {
            font-size: 16px;
            font-weight: 800;
            margin-bottom: 6px;
            letter-spacing: -0.2px;
        }
        .service-card p {
            font-size: 12.5px;
            line-height: 1.45;
            opacity: 0.85;
            margin-bottom: 16px;
        }
        .service-card .card-cta {
            margin-top: auto;
            font-size: 12.5px;
            font-weight: 700;
            padding: 8px 16px;
            border-radius: 999px;
            color: #FFFFFF;
        }
        .card-tamu .card-cta { background: #1D4ED8; }
        .card-survei .card-cta { background: #047857; }

        @media (max-width: 640px) {
            .action-cards-grid {
                grid-template-columns: 1fr;
                gap: 14px;
            }
        }
    </style>
</head>
<body>
    <a href="admin/login.php" class="btn-admin-login">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
        Login Admin
    </a>

    <div class="welcome-container dual-mode">
        <div class="icon-wrapper">
            <img src="assets/images/logo_bkk.webp" alt="Logo Kantor" style="width: 110px; height: auto; object-fit: contain; margin-bottom: 5px;">
        </div>

        <h1>LAYANAN TAMU & SURVEI</h1>
        <p class="subtitle" style="color: #2563EB; font-weight: bold; font-size: 17px; margin-bottom: 4px;">BKK Kelas I Banjarmasin</p>
        <p class="subtitle" style="margin-bottom: 20px;">Pilih layanan, lalu tentukan wilayah kerja di dalam formulir.</p>

        <!-- 2 CARD PILIHAN UTAMA -->
        <div class="action-cards-grid">
            <!-- CARD 1: BUKU TAMU -->
            <a href="form.php" class="service-card card-tamu">
                <div class="card-badge-icon">📋</div>
                <h3>ISI BUKU TAMU</h3>
                <p>Catat data kehadiran dan keperluan kunjungan Anda di wilayah kerja yang Anda pilih.</p>
                <span class="card-cta">Mulai Isi Buku Tamu ➜</span>
            </a>

            <!-- CARD 2: KUESIONER SKM -->
            <a href="kuesioner.php" class="service-card card-survei">
                <div class="card-badge-icon">⭐</div>
                <h3>ISI KUESIONER (SKM)</h3>
                <p>Survei Kepuasan Masyarakat & Persepsi Anti Korupsi terhadap layanan kami.</p>
                <span class="card-cta">Mulai Isi Kuesioner ➜</span>
            </a>
        </div>

        <div style="background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; padding: 12px 20px; width: 100%; margin-bottom: 20px; display: flex; align-items: center; justify-content: center; gap: 10px; color: #1E293B; font-size: 14.5px; font-weight: 600;">
            <span>🕒</span> <span id="liveClockText">Memuat waktu...</span>
        </div>


    </div>

    <div class="system-info-card">
        <div class="system-text">
            <strong>BKK Kelas I Banjarmasin</strong>
            <p>Buku Tamu & Survei Digital v2.1.0 &copy; 2026</p>
        </div>
        <div class="system-developer">
            Code by <span>Muhammad Zailani</span>
        </div>
    </div>

    <script>
        function updateRealTimeClock() {
            const now = new Date();
            const options = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
            document.getElementById('liveClockText').innerText = now.toLocaleDateString('id-ID', options).replace(' pukul', ' -');
        }
        updateRealTimeClock();
        setInterval(updateRealTimeClock, 1000);
    </script>
</body>
</html>