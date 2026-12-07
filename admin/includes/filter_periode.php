<?php
// Dibagikan oleh halaman kunjungan dan kuesioner; $period dan $allowLegacy disediakan pemanggil.
$modeLabels = ['harian'=>'Harian', 'bulanan'=>'Satu Bulan', 'tahunan'=>'Tahunan',
    'custom'=>'Rentang Tanggal', 'rentang_bulan'=>'Rentang Bulan', 'semua'=>'Semua Waktu'];
if ($allowLegacy) $modeLabels['bulan_tahun'] = 'Bulan/Tahun (opsional)';
$periodFields = [
    'harian'=>[['tgl_harian','Tanggal','date']],
    'bulanan'=>[['bln_bulanan','Bulan','month']],
    'tahunan'=>[['thn_tahunan','Tahun','number']],
    'custom'=>[['tgl_mulai','Tanggal Mulai','date'], ['tgl_selesai','Tanggal Akhir','date']],
    'rentang_bulan'=>[['bln_mulai','Bulan Mulai','month'], ['bln_selesai','Bulan Akhir','month']],
];
?>
<div class="period-select">
    <label for="filterType" style="display:block;font-size:13px;color:#475569;margin-bottom:5px;font-weight:700;">Periode Laporan</label>
    <select name="filter" id="filterType" class="filter-input">
        <?php foreach ($modeLabels as $key => $name): ?>
            <option value="<?= $key; ?>" <?= $period['mode'] === $key ? 'selected' : ''; ?>><?= $name; ?></option>
        <?php endforeach; ?>
    </select>
</div>
<?php foreach ($periodFields as $mode => $fields): ?>
    <div class="period-fields" data-period-mode="<?= $mode; ?>" style="display:<?= $period['mode'] === $mode ? 'flex' : 'none'; ?>;gap:10px;flex-wrap:wrap;">
        <?php foreach ($fields as $field): ?>
            <div>
                <label for="<?= $field[0]; ?>" style="display:block;font-size:13px;color:#475569;margin-bottom:5px;font-weight:700;"><?= $field[1]; ?></label>
                <input id="<?= $field[0]; ?>" name="<?= $field[0]; ?>" type="<?= $field[2]; ?>" class="filter-input" value="<?= htmlspecialchars($period['values'][$field[0]], ENT_QUOTES, 'UTF-8'); ?>" <?= $period['mode'] === $mode ? 'required' : 'disabled'; ?> <?= $field[2] === 'number' ? 'min="1000" max="9998" step="1" style="max-width:110px;"' : ''; ?>>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
<?php if ($allowLegacy): ?>
    <div class="period-fields" data-period-mode="bulan_tahun" style="display:<?= $period['mode'] === 'bulan_tahun' ? 'flex' : 'none'; ?>;gap:10px;flex-wrap:wrap;">
        <div>
            <label for="bulan" style="display:block;font-size:13px;color:#475569;margin-bottom:5px;font-weight:700;">Bulan</label>
            <select id="bulan" name="bulan" class="filter-input" <?= $period['mode'] === 'bulan_tahun' ? '' : 'disabled'; ?>>
                <option value="">Semua Bulan</option>
                <?php $names = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']; foreach ($names as $num => $name): ?>
                    <option value="<?= $num; ?>" <?= $period['values']['bulan'] !== '' && (int)$period['values']['bulan'] === $num ? 'selected' : ''; ?>><?= $name; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="tahun" style="display:block;font-size:13px;color:#475569;margin-bottom:5px;font-weight:700;">Tahun</label>
            <input type="number" id="tahun" name="tahun" class="filter-input" placeholder="Semua Tahun" min="1000" max="9998" step="1" value="<?= htmlspecialchars($period['values']['tahun'], ENT_QUOTES, 'UTF-8'); ?>" <?= $period['mode'] === 'bulan_tahun' ? '' : 'disabled'; ?>>
        </div>
    </div>
<?php endif; ?>
