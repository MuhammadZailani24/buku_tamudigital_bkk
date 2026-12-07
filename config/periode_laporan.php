<?php
// Satu aturan periode untuk halaman admin, AJAX, PDF, dan Excel.
function bkk_period_string(array $input, $key, $default = '') {
    if (!array_key_exists($key, $input)) return $default;
    if (!is_string($input[$key])) throw new InvalidArgumentException('Format periode tidak valid.');
    return trim($input[$key]);
}
function bkk_period_date($value) {
    if (!preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $value, $parts)
        || (int)$parts[1] > 9998 || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
        throw new InvalidArgumentException('Tanggal tidak valid. Pilih tanggal yang benar.');
    }
    return new DateTimeImmutable($value . ' 00:00:00');
}
function bkk_period_month($value) {
    return bkk_period_date($value . '-01');
}
function bkk_period_month_label(DateTimeImmutable $date) {
    $months = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $months[(int)$date->format('n')] . ' ' . $date->format('Y');
}
function bkk_period_parse(array $input, $defaultMode = 'harian', $allowLegacy = false) {
    $today = date('Y-m-d');
    $currentMonth = date('Y-m');
    $currentYear = date('Y');
    $defaults = ['tgl_harian'=>$today, 'bln_bulanan'=>$currentMonth, 'thn_tahunan'=>$currentYear,
        'tgl_mulai'=>date('Y-m-01'), 'tgl_selesai'=>$today, 'bln_mulai'=>$currentMonth, 'bln_selesai'=>$currentMonth,
        'bulan'=>'', 'tahun'=>''];
    $mode = bkk_period_string($input, 'filter', $allowLegacy && (isset($input['bulan']) || isset($input['tahun'])) ? 'bulan_tahun' : $defaultMode);
    $modes = ['harian','bulanan','tahunan','custom','rentang_bulan','semua'];
    if ($allowLegacy) $modes[] = 'bulan_tahun';
    if (!in_array($mode, $modes, true)) throw new InvalidArgumentException('Jenis periode tidak valid.');
    $values = $defaults;
    $params = ['filter'=>$mode];
    $start = null; $end = null; $label = 'Semua Waktu'; $month = null; $year = null;
    $fields = ['harian'=>['tgl_harian'], 'bulanan'=>['bln_bulanan'], 'tahunan'=>['thn_tahunan'],
        'custom'=>['tgl_mulai','tgl_selesai'], 'rentang_bulan'=>['bln_mulai','bln_selesai'], 'bulan_tahun'=>['bulan','tahun']];
    foreach ($fields[$mode] ?? [] as $key) {
        $values[$key] = bkk_period_string($input, $key, $defaults[$key]);
        $params[$key] = $values[$key];
    }
    switch ($mode) {
        case 'harian':
            $start = bkk_period_date($values['tgl_harian']);
            $end = $start->modify('+1 day');
            $label = $start->format('d/m/Y');
            break;
        case 'bulanan':
            $start = bkk_period_month($values['bln_bulanan']);
            $end = $start->modify('+1 month');
            $label = bkk_period_month_label($start);
            break;
        case 'tahunan':
            if (!preg_match('/^[1-9][0-9]{3}$/D', $values['thn_tahunan'])) throw new InvalidArgumentException('Tahun tidak valid.');
            $start = bkk_period_date($values['thn_tahunan'] . '-01-01');
            $end = $start->modify('+1 year');
            $label = 'Tahun ' . $values['thn_tahunan'];
            break;
        case 'custom':
            $start = bkk_period_date($values['tgl_mulai']);
            $last = bkk_period_date($values['tgl_selesai']);
            if ($last < $start) throw new InvalidArgumentException('Tanggal selesai tidak boleh sebelum tanggal mulai.');
            $end = $last->modify('+1 day');
            $label = $start->format('d/m/Y') . ' s.d. ' . $last->format('d/m/Y');
            break;
        case 'rentang_bulan':
            $start = bkk_period_month($values['bln_mulai']);
            $last = bkk_period_month($values['bln_selesai']);
            if ($last < $start) throw new InvalidArgumentException('Bulan selesai tidak boleh sebelum bulan mulai.');
            $end = $last->modify('+1 month');
            $label = bkk_period_month_label($start) . ' s.d. ' . bkk_period_month_label($last);
            break;
        case 'bulan_tahun':
            // Kompatibilitas dengan format URL survei sebelumnya (bulan tertentu lintas tahun).
            if ($values['bulan'] !== '') {
                if (!preg_match('/^(0?[1-9]|1[0-2])$/D', $values['bulan'])) throw new InvalidArgumentException('Bulan tidak valid.');
                $month = (int)$values['bulan'];
            }
            if ($values['tahun'] !== '') {
                if (!preg_match('/^[1-9][0-9]{3}$/D', $values['tahun']) || (int)$values['tahun'] > 9998) throw new InvalidArgumentException('Tahun tidak valid.');
                $year = (int)$values['tahun'];
            }
            if ($year !== null) {
                $start = bkk_period_date(sprintf('%04d-%02d-01', $year, $month ?? 1));
                $end = $start->modify($month === null ? '+1 year' : '+1 month');
                $label = $month === null ? 'Tahun ' . $year : bkk_period_month_label($start);
            } elseif ($month !== null) {
                $label = bkk_period_month_label(new DateTimeImmutable(sprintf('2000-%02d-01', $month)));
                $label = str_replace(' 2000', ' (Semua Tahun)', $label);
            }
            break;
    }
    return ['mode'=>$mode, 'values'=>$values, 'params'=>$params, 'start'=>$start, 'end'=>$end, 'month'=>$month, 'label'=>$label];
}
function bkk_period_where(array $period, $column) {
    if (!in_array($column, ['waktu_masuk','waktu_isi','r.waktu_isi'], true)) throw new InvalidArgumentException('Kolom periode tidak valid.');
    if ($period['start'] !== null) {
        // Batas akhir eksklusif: mencakup SELURUH hari/bulan terakhir, hingga pecahan detik.
        return "$column >= '" . $period['start']->format('Y-m-d H:i:s') .
            "' AND $column < '" . $period['end']->format('Y-m-d H:i:s') . "'";
    }
    if ($period['month'] !== null) return "MONTH($column) = " . (int)$period['month'];
    return '1=1';
}
function bkk_period_request(array $input, $defaultMode = 'harian', $allowLegacy = false, $json = false) {
    try {
        return bkk_period_parse($input, $defaultMode, $allowLegacy);
    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
        } else {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><html lang="id"><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Periode tidak valid</title><body style="font-family:Arial;padding:30px;background:#F8FAFC;color:#334155"><h2>Periode laporan tidak valid</h2><p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p><p>Silakan kembali dan perbaiki pilihan waktu.</p><button type="button" onclick="history.back()">Kembali</button></body></html>';
        }
        exit;
    }
}
