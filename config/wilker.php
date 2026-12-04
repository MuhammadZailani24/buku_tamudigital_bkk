<?php
// Satu sumber resmi daftar wilker, label, dan foto kantor.
const BKK_DEFAULT_BACKGROUND = 'assets/images/bg_luar.webp';
const BKK_WILKER = [
    'BKK Induk Banjarmasin'  => ['Kantor Induk BKK Kelas I Banjarmasin', 'assets/images/kantor_induk.webp'],
    'Bandara Syamsudin Noor' => ['Wilayah Kerja Bandara Syamsudin Noor', 'assets/images/kantor_bandara.webp'],
    'Kintap'                => ['Wilayah Kerja Kintap', 'assets/images/kantor_kintap.webp'],
    'Sungai Puting'         => ['Pos Pelayanan Sei Puting', 'assets/images/kantor_sungaiputing.webp'],
    'Satui'                 => ['Wilayah Kerja Satui', 'assets/images/kantor_satui.webp'],
    'Kotabaru'              => ['Wilayah Kerja Kotabaru', 'assets/images/kantor_kotabaru.webp'],
    'Batulicin'             => ['Wilayah Kerja Batulicin', 'assets/images/kantor_batulicin.webp'],
];

function bkk_wilker($value) {
    $value = is_string($value) ? trim($value) : '';
    return isset(BKK_WILKER[$value]) ? $value : '';
}

function bkk_background($wilker) {
    $path = BKK_WILKER[$wilker][1] ?? BKK_DEFAULT_BACKGROUND;
    return is_file(__DIR__ . '/../' . $path) ? $path : BKK_DEFAULT_BACKGROUND;
}

function bkk_wilker_options($selected = '', $full_label = false) {
    foreach (BKK_WILKER as $key => $info) {
        echo '<option value="' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . '" data-bg="' .
            htmlspecialchars(bkk_background($key), ENT_QUOTES, 'UTF-8') . '"' .
            ($key === $selected ? ' selected' : '') . '>' .
            htmlspecialchars($full_label ? $info[0] : $key, ENT_QUOTES, 'UTF-8') . '</option>';
    }
}
