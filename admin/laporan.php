<?php
// admin/laporan.php
session_start();
if (!isset($_SESSION['admin_username'])) { header("Location: login.php"); exit; }

error_reporting(0);
@ini_set('display_errors', 0);
date_default_timezone_set('Asia/Makassar');

require_once '../config/database.php';
require_once '../config/periode_laporan.php';

$is_superadmin = ($_SESSION['admin_role'] === 'super_admin');

// ==========================================================
// 1. ENDPOINT AJAX: CEK DATA TERBARU
// ==========================================================
if (isset($_GET['ajax']) && $_GET['ajax'] == 'check_new') {
    while (ob_get_level()) { ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');

    $last_id = isset($_GET['last_id']) ? intval($_GET['last_id']) : 0;
    
    $period = bkk_period_request($_GET, 'harian', false, true);
    $kat_filter = isset($_GET['kategori_filter']) && is_string($_GET['kategori_filter']) ? $_GET['kategori_filter'] : 'semua_kategori';
    $wilker_filter = $is_superadmin ? (bkk_wilker($_GET['wilker_filter'] ?? '') ?: 'semua_wilker') : $_SESSION['admin_wilker'];
    $where_clause = bkk_period_where($period, 'waktu_masuk');
    if ($kat_filter !== 'semua_kategori') { $where_clause .= " AND kategori = '" . $conn->real_escape_string($kat_filter) . "'"; }
    if ($wilker_filter !== 'semua_wilker') { $where_clause .= " AND wilker = '" . $conn->real_escape_string($wilker_filter) . "'"; }

    $query = "SELECT * FROM kunjungan WHERE id_kunjungan > $last_id AND ($where_clause) ORDER BY id_kunjungan ASC";
    $result = $conn->query($query);
    $new_rows = [];
    $max_id = $last_id;

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            if ($row['id_kunjungan'] > $max_id) $max_id = intval($row['id_kunjungan']);
            $new_rows[] = [
                'id_kunjungan' => $row['id_kunjungan'],
                'waktu_masuk'  => date('d/m/Y H:i', strtotime($row['waktu_masuk'])),
                'wilker'       => htmlspecialchars($row['wilker'] ?? '-'),
                'nama_lengkap' => htmlspecialchars($row['nama_lengkap']),
                'instansi'     => htmlspecialchars($row['instansi']),
                'alamat'       => htmlspecialchars($row['alamat'] ?? '-'),
                'no_telepon'   => htmlspecialchars($row['no_telepon'] ?? '-'),
                'kategori'     => !empty($row['kategori']) ? htmlspecialchars($row['kategori']) : 'Umum / Lainnya',
                'keperluan'    => htmlspecialchars($row['keperluan']),
                'bertemu_dengan'=> htmlspecialchars($row['bertemu_dengan']),
                'foto'         => htmlspecialchars($row['foto'])
            ];
        }
    }

    $count_res = $conn->query("SELECT COUNT(*) as total FROM kunjungan WHERE $where_clause");
    $total_data = ($count_res) ? intval($count_res->fetch_assoc()['total']) : 0;
    
    echo json_encode(['success' => true, 'new_rows' => $new_rows, 'max_id' => $max_id, 'total' => $total_data]); 
    exit();
}

// ==========================================================
// 2. RENDER HALAMAN UTAMA LAPORAN
// ==========================================================
$period = bkk_period_request($_GET);
$kat_filter = isset($_GET['kategori_filter']) && is_string($_GET['kategori_filter']) ? $_GET['kategori_filter'] : 'semua_kategori';
$wilker_filter = $is_superadmin ? (bkk_wilker($_GET['wilker_filter'] ?? '') ?: 'semua_wilker') : $_SESSION['admin_wilker'];
$where_clause = bkk_period_where($period, 'waktu_masuk');
$keterangan = $period['label'];
if ($kat_filter !== 'semua_kategori') { $where_clause .= " AND kategori = '" . $conn->real_escape_string($kat_filter) . "'"; $keterangan .= " | Kategori: " . $kat_filter; }
if ($wilker_filter !== 'semua_wilker') { $where_clause .= " AND wilker = '" . $conn->real_escape_string($wilker_filter) . "'"; $keterangan .= " | Wilker: " . $wilker_filter; }

$result = $conn->query("SELECT * FROM kunjungan WHERE $where_clause ORDER BY waktu_masuk DESC");
$total_data = ($result) ? $result->num_rows : 0;
$highest_id = 0; $all_rows_data = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $highest_id = max($highest_id, (int)$row['id_kunjungan']); 
        $all_rows_data[] = $row;
    }
}

$applied_params = http_build_query(array_merge($period['params'], ['wilker_filter'=>$wilker_filter,'kategori_filter'=>$kat_filter])); 
include 'includes/header.php';
?>

<style>
    @keyframes kedip { 0% { opacity: 1; } 50% { opacity: 0.1; } 100% { opacity: 1; } }
    .bulan-kedip { animation: kedip 1.5s infinite; font-size: 16px; }
    .auto-refresh-box { display: inline-flex; align-items: center; gap: 8px; background-color: #F0FDF4; border: 1px solid #BBF7D0; color: #166534; padding: 6px 14px; border-radius: 50px; font-size: 12.5px; font-weight: bold; }
    @keyframes highlightNew { 0% { background-color: #DCFCE7; } 100% { background-color: transparent; } }
    .new-row-highlight { animation: highlightNew 3s ease-out; }
    .unified-filter-bar { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; background: #F8FAFC; padding: 15px 20px; border-radius: 12px; border: 1px solid #E2E8F0; gap: 20px; }
    .filter-form-group { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; margin: 0; }
    .action-buttons-group { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; }
</style>

<div class="content-wrapper">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 style="font-size: 20px; color: #1E3A8A; margin: 0;">📑 Rekap / Laporan</h2>
        <div class="auto-refresh-box" title="Sistem mendeteksi tamu baru secara otomatis"><span class="bulan-kedip">🌙</span> Live Delta Stream Aktif</div>
    </div>

    <div class="unified-filter-bar">
        <form action="laporan.php" method="GET" id="reportFilter" class="filter-form-group">
            
            <?php if($is_superadmin): ?>
            <div>
                <label style="display:block; font-size: 13px; color: #475569; margin-bottom:5px; font-weight:600;">Wilayah Kerja:</label>
                <select name="wilker_filter" class="filter-input" style="min-width: 140px;">
                    <option value="semua_wilker" <?= $wilker_filter == 'semua_wilker' ? 'selected' : ''; ?>>Semua Wilker</option>
                    <?php
                    bkk_wilker_options($wilker_filter);
                    ?>
                </select>
            </div>
            <?php endif; ?>

            <?php $allowLegacy = false; include 'includes/filter_periode.php'; ?>

            <div>
                <label style="display:block; font-size: 13px; color: #475569; margin-bottom:5px; font-weight:600;">Kategori:</label>
                <select name="kategori_filter" class="filter-input" style="min-width: 150px;">
                    <option value="semua_kategori" <?= $kat_filter == 'semua_kategori' ? 'selected' : ''; ?>>Semua Kategori</option>
                    <?php
                    $kat_scope = $is_superadmin ? '1=1' : "wilker = '" . $conn->real_escape_string($_SESSION['admin_wilker']) . "'";
                    $q_kat = $conn->query("SELECT DISTINCT kategori FROM kunjungan WHERE ($kat_scope) AND kategori IS NOT NULL AND kategori != '' ORDER BY kategori ASC");
                    if($q_kat && $q_kat->num_rows > 0) {
                        while($r_kat = $q_kat->fetch_assoc()) {
                            $kategori_val = htmlspecialchars($r_kat['kategori']);
                            $selected = ($kat_filter == $r_kat['kategori']) ? 'selected' : '';
                            echo "<option value=\"$kategori_val\" $selected>$kategori_val</option>";
                        }
                    }
                    ?>
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn-filter" style="margin-bottom: 0; padding: 10px 15px;">Cari Data</button>
                <a href="laporan.php" class="btn-reset" style="margin-bottom: 0; padding: 10px 15px;">Reset Semua</a>
            </div>
        </form>

        <div class="action-buttons-group">
            <button type="submit" form="reportFilter" formaction="export_excel.php" formtarget="_blank" class="btn-export-excel" style="padding:10px 15px;margin:0;">📗 Export Excel</button>
            <button type="submit" form="reportFilter" formaction="export_pdf.php" formtarget="_blank" class="btn-export-pdf" style="padding:10px 15px;margin:0;">📕 Export PDF</button>
        </div>
    </div>

    <p style="font-size:12px;color:#64748B;margin:10px 0;">Pilih periode dan klik Cari Data untuk memperbarui tabel, atau langsung Export Excel / PDF untuk mencetak pilihan saat ini.</p>
    <div class="card-table" style="margin-top: 20px;">
        <div class="card-header">
            <h3 style="color: #3B82F6; font-size: 14px; text-transform: uppercase;">HASIL REKAP (<?= htmlspecialchars($keterangan, ENT_QUOTES, 'UTF-8'); ?>)</h3>
            <span id="labelTotalTamu" style="font-size: 13px; color: #64748B; font-weight: 600; background: #F1F5F9; padding: 6px 12px; border-radius: 20px;">Total: <?= $total_data; ?> Tamu</span>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th width="3%" style="text-align: center;">No</th>
                        <th width="9%">Waktu</th>
                        <th width="10%">Wilker</th>
                        <th width="12%">Nama Tamu</th>
                        <th width="10%">Instansi</th>
                        <th width="11%">Alamat</th>
                        <th width="10%">No. WA</th>
                        <th width="11%">Kategori</th>
                        <th width="11%">Keperluan</th>
                        <th width="8%">Bertemu</th>
                        <th width="5%" style="text-align: center;">Foto</th>
                    </tr>
                </thead>
                <tbody id="tabelKunjunganBody">
                    <?php 
                    if(count($all_rows_data) > 0) {
                        $no = 1;
                        foreach($all_rows_data as $row) { 
                            $wilker = !empty($row['wilker']) ? htmlspecialchars($row['wilker']) : '-';
                            $kategori = !empty($row['kategori']) ? htmlspecialchars($row['kategori']) : 'Umum / Lainnya';
                            $alamat = !empty($row['alamat']) ? htmlspecialchars($row['alamat']) : '-';
                            $no_wa = !empty($row['no_telepon']) ? htmlspecialchars($row['no_telepon']) : '-';
                    ?>
                    <tr id="row-<?= $row['id_kunjungan']; ?>">
                        <td class="row-number" style="text-align: center; vertical-align: middle;"><?= $no++; ?></td>
                        <td style="vertical-align: middle;"><?= date('d/m/Y H:i', strtotime($row['waktu_masuk'])); ?></td>
                        <td style="vertical-align: middle;"><span style="color:#0369A1; font-weight:bold; font-size:12px;"><?= $wilker; ?></span></td>
                        <td style="vertical-align: middle;"><strong><?= htmlspecialchars($row['nama_lengkap']); ?></strong></td>
                        <td style="vertical-align: middle;"><?= htmlspecialchars($row['instansi']); ?></td>
                        <td style="vertical-align: middle;"><?= $alamat; ?></td>
                        <td style="vertical-align: middle;"><?= $no_wa; ?></td>
                        <td style="vertical-align: middle;"><span style="background: #F0FDF4; color: #166534; padding: 4px 8px; border-radius: 4px; font-size: 11.5px; border: 1px solid #BBF7D0; font-weight: bold;"><?= $kategori; ?></span></td>
                        <td style="vertical-align: middle; color: #475569; font-size: 13px;"><?= htmlspecialchars($row['keperluan']); ?></td>
                        <td style="vertical-align: middle;"><?= htmlspecialchars($row['bertemu_dengan']); ?></td>
                        <td style="text-align: center; vertical-align: middle;">
                            <?php if(!empty($row['foto'])) { ?>
                                <a href="../assets/uploads/<?= htmlspecialchars($row['foto']); ?>" target="_blank"><img src="../assets/uploads/<?= htmlspecialchars($row['foto']); ?>" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #E2E8F0;"></a>
                            <?php } else { ?><span style="font-size: 11px; color: #94A3B8;">No Photo</span><?php } ?>
                        </td>
                    </tr>
                    <?php } } else { echo "<tr id='emptyRow'><td colspan='11' style='text-align:center; padding: 20px;'>Tidak ada data.</td></tr>"; } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../assets/js/filter-periode.js?v=2.1.2"></script>
<script>
    let lastId = <?= $highest_id; ?>;
    setInterval(function() {
        const appliedParams = <?= json_encode($applied_params, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        const ajaxUrl = 'laporan.php?' + appliedParams + '&ajax=check_new&last_id=' + lastId;

        fetch(ajaxUrl).then(response => response.json()).then(data => {
            if (data.success && data.new_rows && data.new_rows.length > 0) {
                const tbody = document.getElementById('tabelKunjunganBody');
                const emptyRow = document.getElementById('emptyRow');
                if (emptyRow) emptyRow.remove();

                data.new_rows.forEach(row => {
                    const newTr = document.createElement('tr');
                    newTr.id = 'row-' + row.id_kunjungan;
                    newTr.className = 'new-row-highlight';
                    newTr.innerHTML = `
                        <td class="row-number" style="text-align: center; vertical-align: middle;">1</td>
                        <td style="vertical-align: middle;">${row.waktu_masuk}</td>
                        <td style="vertical-align: middle;"><span style="color:#0369A1; font-weight:bold; font-size:12px;">${row.wilker}</span></td>
                        <td style="vertical-align: middle;"><strong>${row.nama_lengkap}</strong></td>
                        <td style="vertical-align: middle;">${row.instansi}</td>
                        <td style="vertical-align: middle;">${row.alamat}</td>
                        <td style="vertical-align: middle;">${row.no_telepon}</td>
                        <td style="vertical-align: middle;"><span style="background: #F0FDF4; color: #166534; padding: 4px 8px; border-radius: 4px; font-size: 11.5px; border: 1px solid #BBF7D0; font-weight: bold;">${row.kategori}</span></td>
                        <td style="vertical-align: middle; color: #475569; font-size: 13px;">${row.keperluan}</td>
                        <td style="vertical-align: middle;">${row.bertemu_dengan}</td>
                        <td style="text-align: center; vertical-align: middle;">${row.foto ? `<a href="../assets/uploads/${row.foto}" target="_blank"><img src="../assets/uploads/${row.foto}" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #E2E8F0;"></a>` : `<span style="font-size: 11px; color: #94A3B8;">No Photo</span>`}</td>
                    `;
                    tbody.insertBefore(newTr, tbody.firstChild);
                });
                const rows = tbody.querySelectorAll('tr');
                rows.forEach((tr, index) => { const numCell = tr.querySelector('.row-number'); if (numCell) numCell.innerText = index + 1; });
                lastId = data.max_id;
            }
            if (data.total !== undefined) { document.getElementById('labelTotalTamu').innerText = 'Total: ' + data.total + ' Tamu'; }
        }).catch(error => {});
    }, 5000);
</script>

<?php include 'includes/footer.php'; ?>