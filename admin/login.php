<?php
// admin/login.php
session_start();
require_once '../config/database.php';

// Jika sudah login, langsung lempar ke index
if (isset($_SESSION['admin_username'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $conn->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // Tetap mendukung akun lama (MD5); akun baru menggunakan password_hash.
    if ($user && (password_verify($password, $user['password']) || hash_equals($user['password'], md5($password)))) {
        if ($user['role'] !== 'super_admin' && bkk_wilker($user['wilker']) === '') {
            $error = 'Akun belum memiliki wilayah kerja yang valid. Hubungi Super Admin.';
        } else {
            session_regenerate_id(true);
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_role'] = $user['role'];
            $_SESSION['admin_wilker'] = $user['wilker'];
            $_SESSION['nama_admin'] = $user['nama_admin'] ?: $user['username'];
            header("Location: index.php");
            exit;
        }
    } else {
        $error = 'Username atau Password salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#075B58">
    <title>Login Admin - BKK Banjarmasin</title>
    <style>
        :root { color-scheme: light; --teal:#087F78; --teal-dark:#075B58; --ink:#152E3C; --muted:#64748B; --line:#DCE6E8; }
        * { box-sizing:border-box; }
        body { margin:0; min-height:100vh; min-height:100svh; display:grid; place-items:center; padding:32px; font-family:Inter,"Segoe UI",Arial,sans-serif; color:var(--ink); background: radial-gradient(ellipse at 5% 15%,#D1FAE5 0%,transparent 34%),radial-gradient(ellipse at 96% 85%,#DCEBFD 0%,transparent 40%),#F2F7F8; }
        .login-shell { width:min(100%,1060px); min-height:590px; margin:auto; display:grid; grid-template-columns:1.06fr 1fr; overflow:hidden; background:#fff; border:1px solid rgba(255,255,255,.8); border-radius:28px; box-shadow:0 26px 80px -22px rgba(15,59,70,.23),0 5px 18px rgba(15,59,70,.05); animation:arrive .45s ease-out; }
        .brand-panel { position:relative; isolation:isolate; overflow:hidden; padding:36px 38px; min-height:100%; display:flex; flex-direction:column; justify-content:space-between; color:#fff; background:linear-gradient(155deg,rgba(7,60,64,.88) 0%,rgba(6,94,88,.72) 44%,rgba(4,43,55,.95) 100%),url('../assets/images/kantor_induk.webp') center/cover no-repeat; }
        .brand-panel::after { content:""; position:absolute; z-index:-1; top:-140px; right:-170px; width:360px; height:360px; border-radius:50%; border:1px solid rgba(255,255,255,.18); box-shadow:0 0 0 38px rgba(255,255,255,.035),0 0 0 76px rgba(255,255,255,.035); pointer-events:none; }
        .brand-logo { display:inline-flex; align-items:center; gap:13px; align-self:flex-start; color:#fff; }
        .brand-logo img { width:66px; height:auto; padding:9px 7px; background:white; border-radius:12px; box-shadow:0 4px 14px rgba(0,0,0,.10); }
        .brand-name { font-size:13px; line-height:1.42; font-weight:700; letter-spacing:.1px; }
        .brand-name span { display:block; color:#CCF4E8; font-size:11px; font-weight:500; margin-top:3px; }
        .brand-content { margin:42px 0 34px; }
        .brand-tag { display:inline-flex; gap:8px; align-items:center; padding:8px 12px; background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.22); color:#E0FFF5; font-size:11px; font-weight:750; text-transform:uppercase; letter-spacing:1.15px; border-radius:100px; }
        .brand-tag i { display:block; width:7px; height:7px; border-radius:50%; background:#A7F3D0; box-shadow:0 0 0 4px rgba(167,243,208,.14); }
        .brand-content h1 { margin:19px 0 14px; font-size:clamp(30px,3.3vw,44px); font-weight:780; letter-spacing:-1.8px; line-height:1.12; }
        .brand-content h1 span { color:#A7F3D0; }
        .brand-content p { max-width:340px; color:#E0F2F1; font-size:14px; line-height:1.72; margin:0; }
        .features { display:flex; flex-wrap:wrap; gap:10px; margin-top:23px; }
        .feature { display:flex; gap:8px; align-items:center; font-size:12px; font-weight:600; color:#F1FFFA; padding:9px 11px; border:1px solid rgba(255,255,255,.18); border-radius:9px; background:rgba(3,39,48,.25); }
        .feature svg { color:#A7F3D0; }
        .brand-footer { font-size:11px; color:#D4E9E6; padding-top:22px; border-top:1px solid rgba(255,255,255,.18); line-height:1.5; }
        .login-panel { position:relative; display:flex; flex-direction:column; justify-content:center; padding:45px 48px 38px; }
        .back-link { display:inline-flex; align-items:center; gap:7px; align-self:flex-start; color:#526878; font-size:12px; text-decoration:none; font-weight:650; margin-bottom:30px; }
        .back-link:hover { color:var(--teal); }
        .login-icon { display:grid; place-items:center; width:52px; height:52px; border-radius:15px; color:var(--teal-dark); background:#D9F5EF; margin-bottom:18px; }
        .login-panel h2 { margin:0; font-size:29px; line-height:1.2; letter-spacing:-.9px; color:var(--ink); }
        .login-subtitle { font-size:14px; line-height:1.6; color:var(--muted); margin:9px 0 27px; }
        .form-group { margin-bottom:18px; }
        .form-group label { display:block; font-size:13px; color:#34495B; font-weight:700; margin-bottom:8px; }
        .input-wrap { display:flex; align-items:center; gap:11px; padding:0 13px; min-height:51px; border:1px solid var(--line); border-radius:11px; background:#F7FAFB; transition:background .18s,border .18s,box-shadow .18s; color:#8A9CA7; }
        .input-wrap:focus-within { border-color:#12A598; background:#fff; box-shadow:0 0 0 3px rgba(8,127,120,.12); color:var(--teal); }
        .input-wrap input { flex:1; min-width:0; width:100%; border:0; outline:none; background:transparent; font:inherit; font-size:14px; color:var(--ink); padding:14px 0; }
        .input-wrap input::placeholder { color:#98A7B4; }
        svg { flex-shrink:0; }
        .password-toggle { display:grid; place-items:center; background:transparent; border:0; border-radius:7px; color:#64748B; cursor:pointer; min-height:34px; min-width:34px; padding:6px; }
        .password-toggle[hidden] { display:none; }
        .password-toggle:hover { background:#E5F3F0; color:var(--teal); }
        .btn-login { margin-top:5px; display:flex; justify-content:center; align-items:center; gap:10px; width:100%; min-height:51px; border:0; cursor:pointer; border-radius:11px; font:inherit; font-size:14px; font-weight:750; color:white; background:linear-gradient(105deg,#087F78,#059669); box-shadow:0 8px 19px rgba(8,127,120,.24); transition:transform .18s,box-shadow .18s,filter .18s; }
        .btn-login:hover { transform:translateY(-1px); box-shadow:0 11px 24px rgba(8,127,120,.32); filter:brightness(1.05); }
        .btn-login:active { transform:translateY(0); }
        a:focus-visible,button:focus-visible { outline:3px solid #38BDF8; outline-offset:3px; }
        .alert { display:flex; align-items:flex-start; gap:9px; background:#FFF1F2; color:#9F1239; padding:11px 12px; border-radius:10px; font-size:13px; line-height:1.45; margin-bottom:18px; border:1px solid #FECDD3; }
        .help { display:flex; align-items:flex-start; gap:9px; background:#F0F9FF; color:#075985; padding:11px 13px; border-radius:10px; font-size:12px; line-height:1.5; margin:24px 0 0; }
        .copyright { color:#64748B; text-align:center; font-size:11px; line-height:1.5; margin:24px 0 0; }
        @keyframes arrive { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }
        @media (max-width:850px) { body { padding:20px; } .login-panel { padding:32px; } .brand-panel { padding:30px; } .brand-content h1 { font-size:34px; } }
        @media (max-width:650px) {
            body { padding:14px; display:block; }
            .login-shell { grid-template-columns:1fr; min-height:0; max-width:460px; border-radius:22px; }
            .brand-panel { padding:22px; gap:18px; min-height:0; background-position:center 38%; }
            .brand-logo img { width:53px; padding:7px 5px; }
            .brand-content { margin:6px 0 1px; }
            .brand-tag { font-size:9px; padding:6px 10px; }
            .brand-content h1 { font-size:27px; letter-spacing:-.9px; margin:12px 0 7px; }
            .brand-content p { font-size:12px; }
            .features,.brand-footer { display:none; }
            .login-panel { padding:24px; }
            .back-link { margin-bottom:19px; }
            .login-icon { width:44px; height:44px; margin-bottom:12px; }
            .login-panel h2 { font-size:26px; }
            .login-subtitle { font-size:13px; margin:7px 0 21px; }
            .help { margin-top:19px; }
            .copyright { margin-top:20px; }
        }
        @media (prefers-reduced-motion:reduce) { *,*::before,*::after { animation:none!important; transition:none!important; } }
    </style>
</head>
<body>
    <main class="login-shell">
        <section class="brand-panel" aria-labelledby="brand-heading">
            <div class="brand-logo">
                <img src="../assets/images/logo_bkk.webp" alt="Logo BKK">
                <div class="brand-name">BKK Kelas I Banjarmasin<span>Balai Kekarantinaan Kesehatan</span></div>
            </div>
            <div class="brand-content">
                <div class="brand-tag"><i aria-hidden="true"></i> Portal Administrasi</div>
                <h1 id="brand-heading">Buku Tamu <span>&amp; Survei Digital.</span></h1>
                <p>Kelola data kunjungan dan survei kepuasan masyarakat secara terpusat untuk seluruh wilayah kerja.</p>
                <div class="features">
                    <div class="feature"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M9 10h6M9 14h6M9 18h4"/></svg> Buku tamu</div>
                    <div class="feature"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19h16M7 15v-4M12 15V5M17 15V8"/></svg> Laporan &amp; SKM</div>
                </div>
            </div>
            <div class="brand-footer">BKK Kelas I Banjarmasin<br>Pelayanan publik yang profesional dan berintegritas.</div>
        </section>
        <section class="login-panel" aria-labelledby="login-heading">
            <a href="../index.php" class="back-link">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg> Kembali ke halaman utama
            </a>
            <div class="login-icon"><svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg></div>
            <h2 id="login-heading">Selamat datang, Admin!</h2>
            <p class="login-subtitle">Masuk dengan akun Anda untuk mengakses dashboard pengelolaan.</p>

            <?php if ($error !== ''): ?>
                <div class="alert" role="alert"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg><span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrap">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M4.5 20v-2a5.5 5.5 0 0 1 5.5-5.5h4a5.5 5.5 0 0 1 5.5 5.5v2"/></svg>
                        <input id="username" name="username" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Masukkan username" required value="<?= htmlspecialchars(isset($username) ? $username : '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/></svg>
                        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan password" required>
                        <button type="button" id="togglePassword" class="password-toggle" aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan password" hidden>
                            <svg id="eyeOpen" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg id="eyeClosed" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none"><path d="m3 3 18 18M10.6 10.7a2 2 0 0 0 2.7 2.7M9.9 5.3a11 11 0 0 1 2.1-.3c6.4 0 10 7 10 7a17 17 0 0 1-2.5 3.2M6.2 6.2C3.3 8.1 2 12 2 12s3.6 7 10 7a11 11 0 0 0 4.1-.8"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn-login">Masuk ke Dashboard <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></button>
            </form>
            <p class="help"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg> Akses khusus petugas yang berwenang. Hubungi Super Admin jika Anda mengalami kendala login.</p>
            <p class="copyright">&copy; 2026 BKK Kelas I Banjarmasin · Code by Muhammad Zailani</p>
        </section>
    </main>
    <script>
        (function () {
            const input = document.getElementById('password');
            const toggle = document.getElementById('togglePassword');
            const eyeOpen = document.getElementById('eyeOpen');
            const eyeClosed = document.getElementById('eyeClosed');
            toggle.hidden = false;
            toggle.addEventListener('click', function () {
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', String(visible));
                toggle.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
                toggle.title = visible ? 'Sembunyikan password' : 'Tampilkan password';
                eyeOpen.style.display = visible ? 'none' : 'block';
                eyeClosed.style.display = visible ? 'block' : 'none';
            });
        })();
    </script>
</body>
</html>
