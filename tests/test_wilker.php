<?php
// php tests/test_wilker.php (tidak memerlukan database).
require_once __DIR__ . '/../config/wilker.php';
function check($condition, $message) {
    if (!$condition) { fwrite(STDERR, "GAGAL: $message\n"); exit(1); }
}
check(count(BKK_WILKER) === 7, '7 wilker');
foreach (BKK_WILKER as $name => $entry) {
    check(bkk_wilker($name) === $name, $name);
    check(is_file(__DIR__ . '/../' . bkk_background($name)), "foto tersedia/fallback: $name");
    if ($name !== 'Kotabaru') check(bkk_background($name) === $entry[1], "foto asli: $name");
}
check(bkk_wilker('') === '', 'wilker kosong ditolak');
check(bkk_wilker('wilker palsu') === '', 'wilker asing ditolak');
check(bkk_wilker([]) === '', 'array ditolak');
check(bkk_background('') === BKK_DEFAULT_BACKGROUND, 'foto awal');
ob_start(); bkk_wilker_options('Satui'); $options = ob_get_clean();
check(substr_count($options, '<option ') === 7, 'opsi lengkap');
check(substr_count($options, ' selected') === 1, 'satu pilihan terpilih');
echo "PASS: daftar, validasi, opsi, dan foto wilker.\n";
