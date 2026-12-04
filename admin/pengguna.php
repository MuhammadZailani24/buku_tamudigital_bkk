<?php
session_start();
if (!isset($_SESSION['admin_username'])) { header("Location: login.php"); exit; }
if (($_SESSION['admin_role'] ?? '') !== 'super_admin') { http_response_code(403); exit('Akses khusus Super Admin.'); }
require_once '../config/database.php';
$_SESSION['csrf_pengguna'] = $_SESSION['csrf_pengguna'] ?? bin2hex(random_bytes(32));
$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_pengguna'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403); exit('Permintaan tidak valid.');
    }
    if (isset($_POST['tambah_user'])) {
        $nama = trim($_POST['nama_admin'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';
        $wilker = $role === 'super_admin' ? 'Semua Wilker' : bkk_wilker($_POST['wilker'] ?? '');
        if ($nama === '' || $username === '' || $password === '' || !in_array($role, ['super_admin','admin_wilker'], true) || $wilker === '') {
            $pesan = 'Gagal: lengkapi data akun, peran dan wilayah kerja.';
        } else {
            $stmt = $conn->prepare("SELECT id_admin FROM admin_users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $exists = $stmt->get_result()->num_rows > 0;
            $stmt->close();
            if ($exists) { $pesan = 'Gagal: username sudah digunakan.'; }
            else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO admin_users (nama_admin, username, password, role, wilker) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $nama, $username, $hash, $role, $wilker);
                $pesan = $stmt->execute() ? 'Akun berhasil ditambahkan.' : 'Gagal menyimpan akun.';
                $stmt->close();
            }
        }
    } elseif (isset($_POST['hapus_user'])) {
        $id = (int)$_POST['hapus_user'];
        $current = $_SESSION['admin_username'];
        $stmt = $conn->prepare("DELETE FROM admin_users WHERE id_admin = ? AND username <> ?");
        $stmt->bind_param("is", $id, $current);
        $stmt->execute();
        $pesan = $stmt->affected_rows > 0 ? 'Akun berhasil dihapus.' : 'Akun tidak dapat dihapus.';
        $stmt->close();
    }
}
$q_admin = $conn->query("SELECT id_admin, username, nama_admin, role, wilker FROM admin_users ORDER BY id_admin");
include 'includes/header.php';
?>
<div class="content-wrapper">
    <h2 style="color:#1E3A8A;margin-bottom:18px;">👥 Manajemen Pengguna</h2>
    <?php if ($pesan !== ''): ?><div style="padding:12px;background:#F1F5F9;border-radius:8px;margin-bottom:16px;"><?= htmlspecialchars($pesan); ?></div><?php endif; ?>
    <div class="card-table" style="padding:20px;margin-bottom:20px;">
        <h3 style="color:#1E3A8A;margin-bottom:14px;">Tambah Akun Admin</h3>
        <form method="POST" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end;">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_pengguna']); ?>">
            <label>Nama Lengkap<input type="text" name="nama_admin" maxlength="150" required style="display:block;width:100%;padding:10px;border:1px solid #CBD5E1;border-radius:6px;"></label>
            <label>Username<input type="text" name="username" maxlength="50" required style="display:block;width:100%;padding:10px;border:1px solid #CBD5E1;border-radius:6px;"></label>
            <label>Password<input type="password" name="password" required style="display:block;width:100%;padding:10px;border:1px solid #CBD5E1;border-radius:6px;"></label>
            <label>Peran<select name="role" id="roleAdmin" required style="display:block;width:100%;padding:10px;border:1px solid #CBD5E1;border-radius:6px;"><option value="admin_wilker">Admin Wilker</option><option value="super_admin">Super Admin</option></select></label>
            <label>Wilayah Kerja<select name="wilker" id="wilkerAdmin" required style="display:block;width:100%;padding:10px;border:1px solid #CBD5E1;border-radius:6px;"><option value="">-- Pilih Wilker --</option><?php bkk_wilker_options(); ?></select></label>
            <button name="tambah_user" type="submit" style="background:#2563EB;color:white;border:0;border-radius:6px;padding:11px;font-weight:bold;">Simpan Akun</button>
        </form>
    </div>
    <div class="card-table">
        <div class="card-header"><h3>Daftar Akun Akses</h3></div>
        <div class="table-responsive"><table>
            <thead><tr><th>No.</th><th>Nama</th><th>Username</th><th>Peran</th><th>Wilayah Kerja</th><th>Aksi</th></tr></thead>
            <tbody><?php $no=1; while ($row = $q_admin->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++; ?></td><td><?= htmlspecialchars($row['nama_admin'] ?: $row['username']); ?></td><td><?= htmlspecialchars($row['username']); ?></td>
                    <td><?= $row['role'] === 'super_admin' ? 'Super Admin' : 'Admin Wilker'; ?></td><td><?= htmlspecialchars($row['wilker'] ?? '-'); ?></td>
                    <td><?php if ($row['username'] !== $_SESSION['admin_username']): ?>
                        <form method="POST" onsubmit="return confirm('Yakin ingin menghapus akun ini?');">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_pengguna']); ?>">
                            <button type="submit" name="hapus_user" value="<?= (int)$row['id_admin']; ?>" style="background:#DC2626;color:white;border:0;padding:7px 10px;border-radius:6px;">Hapus</button>
                        </form>
                    <?php else: ?>Akun Anda<?php endif; ?></td>
                </tr>
            <?php endwhile; ?></tbody>
        </table></div>
    </div>
</div>
<script>
const roleAdmin = document.getElementById('roleAdmin');
const wilkerAdmin = document.getElementById('wilkerAdmin');
function syncRole() { const all = roleAdmin.value === 'super_admin'; wilkerAdmin.disabled = all; wilkerAdmin.required = !all; }
roleAdmin.addEventListener('change', syncRole); syncRole();
</script>
<?php include 'includes/footer.php'; ?>
