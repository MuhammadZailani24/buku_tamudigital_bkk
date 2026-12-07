<?php
require_once __DIR__ . '/../config/periode_laporan.php';
date_default_timezone_set('Asia/Makassar');
function expect($actual, $expected) {
    if ($actual !== $expected) throw new RuntimeException(var_export([$actual,$expected],true));
}
function bounds($input, $start, $end, $legacy=false) {
    $p = bkk_period_parse($input, 'semua', $legacy);
    foreach (['waktu_masuk','waktu_isi','r.waktu_isi'] as $col) {
        expect(bkk_period_where($p,$col), "$col >= '$start 00:00:00' AND $col < '$end 00:00:00'");
    }
    expect(bkk_period_parse($p['params'], 'semua', $legacy)['label'], $p['label']);
}
bounds(['filter'=>'custom','tgl_mulai'=>'2026-01-01','tgl_selesai'=>'2026-03-31'],'2026-01-01','2026-04-01');
bounds(['filter'=>'custom','tgl_mulai'=>'2026-12-31','tgl_selesai'=>'2026-12-31'],'2026-12-31','2027-01-01');
bounds(['filter'=>'rentang_bulan','bln_mulai'=>'2026-11','bln_selesai'=>'2027-02'],'2026-11-01','2027-03-01');
bounds(['filter'=>'rentang_bulan','bln_mulai'=>'2028-02','bln_selesai'=>'2028-02'],'2028-02-01','2028-03-01');
bounds(['filter'=>'harian','tgl_harian'=>'2028-02-29'],'2028-02-29','2028-03-01');
bounds(['filter'=>'bulanan','bln_bulanan'=>'2026-12'],'2026-12-01','2027-01-01');
bounds(['filter'=>'tahunan','thn_tahunan'=>'2026'],'2026-01-01','2027-01-01');
bounds(['bulan'=>'2','tahun'=>'2028'],'2028-02-01','2028-03-01',true);
bounds(['tahun'=>'2027'],'2027-01-01','2028-01-01',true);
expect(bkk_period_where(bkk_period_parse(['bulan'=>'2'],'semua',true),'r.waktu_isi'),'MONTH(r.waktu_isi) = 2');
expect(bkk_period_where(bkk_period_parse(['filter'=>'semua']),'waktu_isi'),'1=1');
expect(bkk_period_parse(['filter'=>'rentang_bulan','bln_mulai'=>'2026-11','bln_selesai'=>'2027-02'])['label'],'November 2026 s.d. Februari 2027');
$invalid = [
    ['filter'=>'custom','tgl_mulai'=>'2026-04-01','tgl_selesai'=>'2026-03-31'],
    ['filter'=>'rentang_bulan','bln_mulai'=>'2027-01','bln_selesai'=>'2026-12'],
    ['filter'=>'harian','tgl_harian'=>'2026-02-29'],
    ['filter'=>'harian','tgl_harian'=>[]],
    ['filter'=>'harian','tgl_harian'=>'2026-01-01 OR 1=1'],
    ['filter'=>'custom','tgl_mulai'=>'','tgl_selesai'=>'2026-01-01'],
    ['filter'=>'rentang_bulan','bln_mulai'=>'2026-13','bln_selesai'=>'2027-02'],
    ['filter'=>'tahunan','thn_tahunan'=>'9999'],
    ['filter'=>'tidak-valid'],
];
foreach ($invalid as $query) {
    try { bkk_period_parse($query); throw new RuntimeException('Seharusnya ditolak'); }
    catch (InvalidArgumentException $e) {}
}
echo "PASS: periode, batas akhir, tahun kabisat, lintas tahun, URL lama, validasi.\n";
