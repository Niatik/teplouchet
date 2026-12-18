<?php

/**
 * Расчёты по показаниям теплосчётчиков.
 *
 * Код перенесён из Laravel 5.0 / PHP 5-7. Формулы, коэффициенты и пороги не менялись.
 * PHP 8 иначе обращается с нечисловыми строками, поэтому все значения из показаний
 * приводятся к числу через legacy_num() по старым правилам.
 */
use App\Models\Node;

/**
 * Приведение значения к числу так, как это делал PHP 7:
 * "" и нечисловая строка дают 0, "24,00" даёт 24, "  1.5" даёт 1.5, null даёт 0.
 * PHP 8 в этих случаях бросает TypeError или меняет результат сравнения.
 */
function legacy_num($value): int|float
{
    if (is_int($value) || is_float($value)) {
        return $value;
    }
    if ($value === null || $value === false) {
        return 0;
    }
    if ($value === true) {
        return 1;
    }
    if (! is_string($value)) {
        return 0;
    }
    if (! preg_match('/^[ \t\n\r\v\f]*[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?/', $value, $m)) {
        return 0;
    }
    $number = trim($m[0]);
    if (preg_match('/^[+-]?\d+$/', $number) && abs((float) $number) < PHP_INT_MAX) {
        return (int) $number;
    }

    return (float) $number;
}

/**
 * Приборы, показания которых выводятся как у ТСРВ-030: 10 ТСРВ-030(031,032), 41 ТСРВ-033(034), 78 ТСРВ-042.
 */
function is_tsrv_device(?int $device_id): bool
{
    return in_array($device_id, [10, 41, 78], true);
}

/**
 * Ключи показаний и делители (приведение к т, Гкал, ч) для приборов группы ТСРВ.
 * У ТСРВ-030 интеграторы в секундах, кг и Дж, у ТСРВ-042 в минутах, т и Гкал.
 *
 * @return array{time: string, time_divisor: int|float, m1: string, m2: string, m3: string, mass_divisor: int|float, heat: string, heat_divisor: int|float, downtime: string, downtime_divisor: int|float}
 */
function tsrv_fields(?int $device_id): array
{
    if ($device_id === 78) {
        return [
            'time' => 'Tраб_со_ТС1', 'time_divisor' => 60,
            'm1' => 'M1', 'm2' => 'M2', 'm3' => 'M3', 'mass_divisor' => 1,
            'heat' => 'Qсо_ТС1', 'heat_divisor' => 1,
            'downtime' => 'Tпр_со_отк_ТС1', 'downtime_divisor' => 60,
        ];
    }

    return [
        'time' => 'Tнар', 'time_divisor' => 3600,
        'm1' => 'm1', 'm2' => 'm2', 'm3' => 'm3', 'mass_divisor' => 1000,
        'heat' => 'W6', 'heat_divisor' => 4186.80174034068,
        'downtime' => 'Tпр', 'downtime_divisor' => 3600,
    ];
}

function calcReadings(Node $node, $date_from, $date_to, $hourly)
{
    $date_from = $date_from ? (int) $date_from : null;
    $date_to = $date_to ? (int) $date_to : null;
    $code = $node->kod_edinic;
    if (! $date_from) {
        if (! $hourly) {
            $date_from = time() - (30 * 24 * 60 * 60);
        } else {
            $date_from = time() - (2 * 24 * 60 * 60);
        }
    }
    if (! $date_to) {
        if ($hourly) {
            $date_to = time() + 18000;
        } else {
            $date_to = time();
        }
    }
    if ($hourly) {
        $readings = $node->hourly_readings()->where('date_reading', '>=', $date_from - 24 * 60 * 60)
            ->where('date_reading', '<=', $date_to)->get();
    } else {
        $readings = $node->daily_readings()->where('date_reading', '>=', $date_from - 24 * 60 * 60)
            ->where('date_reading', '<=', $date_to)->get();
    }

    $date_from = date('d.m.Y', $date_from);
    $date_to = date('d.m.Y', $date_to);

    $col_headers = [];
    $reading_rows = [];
    $device_id = $node->device?->id;

    /******************** ТВ7 ********************/
    if ($device_id == 65) {
        $col_headers[] = 'Дата';
        $col_headers[] = 'ВНР, ч';
        $col_headers[] = 'Tx, °C';
        $col_headers[] = 'T1, °C';
        $col_headers[] = 'T2, °C';
        $col_headers[] = 'ΔT, °C';
        $col_headers[] = 'M1, т';
        $col_headers[] = 'M2, т';
        $col_headers[] = 'ΔM, т';
        $col_headers[] = 'Qтв, Гкал';
        $col_headers[] = 'Qг, Гкал';
    }

    /******************** ТСРВ ********************/
    if (is_tsrv_device($device_id)) {
        $col_headers[] = 'Дата';
        $col_headers[] = 'ВНР, ч';
        $col_headers[] = 'T1, °C';
        $col_headers[] = 'T2, °C';
        $col_headers[] = 'T3, °C';
        $col_headers[] = 'ΔT, °C';
        $col_headers[] = 'M1, т';
        $col_headers[] = 'M2, т';
        $col_headers[] = 'M3, т';
        $col_headers[] = 'ΔM, т';
        $col_headers[] = 'W, Гкал';
    }

    /******************** ВКТ-7 ********************/
    if ($device_id == 31) {
        $col_headers[] = 'Дата';
        $col_headers[] = 'ВНР, ч';
        $col_headers[] = 'T1, °C';
        $col_headers[] = 'T2, °C';
        $col_headers[] = 'ΔT, °C';
        $col_headers[] = 'M1, т';
        $col_headers[] = 'M2, т';
        $col_headers[] = 'ΔM, т';
        $col_headers[] = 'Qобщ, Гкал';
        $col_headers[] = 'Qг, Гкал';
        $col_headers[] = 'НС';
    }

    /******************** ТСРВ-24М ********************/
    if ($device_id == 49 || $device_id == 33) {
        $col_headers[] = 'Дата';
        $col_headers[] = 'ВНР, ч';
        $col_headers[] = 'T1, °C';
        $col_headers[] = 'T2, °C';
        $col_headers[] = 'ΔT, °C';
        $col_headers[] = 'M1, т';
        $col_headers[] = 'M2, т';
        $col_headers[] = 'ΔM, т';
        $col_headers[] = 'Wот, Гкал';
        $col_headers[] = 'Wг, Гкал';
    }

    $arr_prev = [];
    $is_first = true;
    foreach ($readings as $reading) {
        $arr = json_decode($reading->data_reading, true) ?: [];
        $reading_row = [];

        /******************** ТВ7 ********************/
        if ($device_id == 65) {
            if (! $is_first) {
                $date = $arr['ДатаВремя'] ?? '';
                $vnr = legacy_num($arr['ВНР_ТВ1'] ?? null);
                $th = legacy_num($arr['tх_ТВ1'] ?? null);
                $t1 = legacy_num($arr['t1'] ?? null);
                $t2 = legacy_num($arr['t2'] ?? null);
                $dt = legacy_num($arr['dt_ТВ1'] ?? null);
                $m1 = legacy_num($arr['M1'] ?? null);
                $m2 = legacy_num($arr['M2'] ?? null);
                $dm = legacy_num($arr['dM_ТВ1'] ?? null);
                $qtv = legacy_num($arr['Qтв_ТВ1'] ?? null);
                $qg = legacy_num($arr['Qг_ТВ1'] ?? null);
                $fail = check_parameters($t1, $t2, $dt, $vnr, $m1, $m2, $dm);

                $t = strtotime("$date");
                if ($hourly) {
                    $date = date('d.m.Y H:i:s', $t);
                } else {
                    $date = date('d.m.Y', $t);
                }
                $vnr = num_format($vnr, 2, ',', ' ');
                $th = num_format($th, 2, '.', ' ');
                $t1 = num_format($t1, 2, '.', ' ');
                $t2 = num_format($t2, 2, '.', ' ');
                $dt = num_format($dt, 2, '.', ' ');
                $m1 = num_format($m1, 3, '.', ' ');
                $m2 = num_format($m2, 3, '.', ' ');
                $dm = num_format($dm, 3, '.', ' ');
                $qtv = num_format($qtv / 4.187605, 3, '.', ' ');
                $qg = num_format($qg / 4.187605, 3, '.', ' ');

                $reading_row[] = $date;
                $reading_row[] = $vnr;
                $reading_row[] = $th;
                $reading_row[] = $t1;
                $reading_row[] = $t2;
                $reading_row[] = $dt;
                $reading_row[] = $m1;
                $reading_row[] = $m2;
                $reading_row[] = $dm;
                $reading_row[] = $qtv;
                $reading_row[] = $qg;
                $reading_row[] = $reading->ignore_fail;
                if ($reading->ignore_fail) {
                    $reading_row[] = false;
                } else {
                    $reading_row[] = $fail['fail_message'];
                }
                $reading_row[] = $reading->date_reading;

                $reading_rows[] = $reading_row;
            }
        }

        /******************** ВКТ-7 ********************/
        if ($device_id == 31) {
            if (! $is_first) {
                $date = $arr['ДатаВремя'] ?? '';
                $vnr = legacy_num($arr['ВНР_Тв1'] ?? null);
                $t1 = legacy_num($arr['t1_Тв1'] ?? null);
                $t2 = legacy_num($arr['t2_Тв1'] ?? null);
                $dt = legacy_num($arr['dt_Тв1'] ?? null);
                $m1 = legacy_num($arr['M1_Тв1'] ?? null);
                $m2 = legacy_num($arr['M2_Тв1'] ?? null);
                $qo = legacy_num($arr['Qо_Тв1'] ?? null);
                $qg = legacy_num($arr['Qг_Тв1'] ?? null);
                $ns = legacy_num($arr['НС_Тв1'] ?? null);
                if ($code == 2) {
                    $fail = check_parameters($t1 / 100, $t2 / 100, $dt / 100, $vnr, $m1 / 100, $m2 / 100, (legacy_num($arr['M1_Тв1'] ?? null) - legacy_num($arr['M2_Тв1'] ?? null)) / 100);
                } else {
                    $fail = check_parameters($t1 / 100, $t2 / 100, $dt / 100, $vnr, $m1 / 1000, $m2 / 1000, (legacy_num($arr['M1_Тв1'] ?? null) - legacy_num($arr['M2_Тв1'] ?? null)) / 1000);
                }

                $t = strtotime("$date");
                if ($hourly) {
                    $date = date('d.m.Y H:i:s', $t);
                } else {
                    $date = date('d.m.Y', $t);
                }
                $vnr = num_format($vnr, 2, '.', ' ');
                $t1 = num_format($t1 / 100, 2, '.', ' ');
                $t2 = num_format($t2 / 100, 2, '.', ' ');
                $dt = num_format($dt / 100, 2, '.', ' ');
                if ($code == 2) {
                    $m1 = num_format($m1 / 100, 3, '.', ' ');
                    $m2 = num_format($m2 / 100, 3, '.', ' ');
                    $dm = num_format((legacy_num($arr['M1_Тв1'] ?? null) - legacy_num($arr['M2_Тв1'] ?? null)) / 1000, 2, '.', ' ');
                    $qo = num_format($qo / 1000, 2, '.', ' ');
                    $qg = num_format($qg / 1000, 2, '.', ' ');
                } else {
                    $m1 = num_format($m1 / 1000, 3, '.', ' ');
                    $m2 = num_format($m2 / 1000, 3, '.', ' ');
                    $dm = num_format((legacy_num($arr['M1_Тв1'] ?? null) - legacy_num($arr['M2_Тв1'] ?? null)) / 1000, 2, '.', ' ');
                    $qo = num_format($qo / 10000, 2, '.', ' ');
                    $qg = num_format($qg / 10000, 2, '.', ' ');

                }

                $reading_row[] = $date;
                $reading_row[] = $vnr;
                $reading_row[] = $t1;
                $reading_row[] = $t2;
                $reading_row[] = $dt;
                $reading_row[] = $m1;
                $reading_row[] = $m2;
                $reading_row[] = $dm;
                $reading_row[] = $qo;
                $reading_row[] = $qg;
                $reading_row[] = ($ns != 32) ? '*' : ' ';
                $reading_row[] = $reading->ignore_fail;
                if ($reading->ignore_fail) {
                    $reading_row[] = false;
                } else {
                    $reading_row[] = $fail['fail_message'];
                }
                $reading_row[] = $reading->date_reading;

                $reading_rows[] = $reading_row;
            }
        }

        /******************** ТСРВ ********************/
        if (is_tsrv_device($device_id)) {
            if (! $is_first) {
                $f = tsrv_fields($device_id);
                $date = $arr['ДатаВремя'] ?? '';
                $tnar = legacy_num($arr[$f['time']] ?? null);
                $tnar_prev = legacy_num($arr_prev[$f['time']] ?? null);
                $t1 = legacy_num($arr['t1'] ?? null);
                $t2 = legacy_num($arr['t2'] ?? null);
                $t3 = legacy_num($arr['t3'] ?? null);
                $m1 = legacy_num($arr[$f['m1']] ?? null);
                $m1_prev = legacy_num($arr_prev[$f['m1']] ?? null);
                $m2 = legacy_num($arr[$f['m2']] ?? null);
                $m2_prev = legacy_num($arr_prev[$f['m2']] ?? null);
                $m3 = legacy_num($arr[$f['m3']] ?? null);
                $m3_prev = legacy_num($arr_prev[$f['m3']] ?? null);
                $w = legacy_num($arr[$f['heat']] ?? null);
                $w_prev = legacy_num($arr_prev[$f['heat']] ?? null);
                $fail = check_parameters($t1 / 100, $t2 / 100, ($t1 - $t2) / 100, ($tnar - $tnar_prev) / $f['time_divisor'], ($m1 - $m1_prev) / $f['mass_divisor'], ($m2 - $m2_prev) / $f['mass_divisor'], (($m1 - $m1_prev) - ($m2 - $m2_prev)) / $f['mass_divisor']);

                $t = strtotime($date);
                if ($hourly) {
                    $date = date('d.m.Y H:i:s', $t);
                } else {
                    $date = date('d.m.Y', $t);
                }
                $vnr = num_format((($tnar - $tnar_prev) / $f['time_divisor']), 2, '.', ' ');
                $dt = num_format(($t1 - $t2) / 100, 2, '.', ' ');
                $t1 = num_format($t1 / 100, 2, '.', ' ');
                $t2 = num_format($t2 / 100, 2, '.', ' ');
                $t3 = num_format($t3 / 100, 2, '.', ' ');
                $dm = num_format((($m1 - $m1_prev) - ($m2 - $m2_prev)) / $f['mass_divisor'], 3, '.', ' ');
                $m1 = num_format(($m1 - $m1_prev) / $f['mass_divisor'], 3, '.', ' ');
                $m2 = num_format(($m2 - $m2_prev) / $f['mass_divisor'], 3, '.', ' ');
                $m3 = num_format(($m3 - $m3_prev) / $f['mass_divisor'], 3, '.', ' ');
                $w = num_format(($w - $w_prev) / $f['heat_divisor'], 3, ',', ' ');
                // $fail = check_parameters($t1, $t2, $dt, $vnr, $m1, $m2, $dm);

                $reading_row[] = $date;
                $reading_row[] = $vnr;
                $reading_row[] = $t1;
                $reading_row[] = $t2;
                $reading_row[] = $t3;
                $reading_row[] = $dt;
                $reading_row[] = $m1;
                $reading_row[] = $m2;
                $reading_row[] = $m3;
                $reading_row[] = $dm;
                $reading_row[] = $w;
                $reading_row[] = $reading->ignore_fail;
                if ($reading->ignore_fail) {
                    $reading_row[] = false;
                } else {
                    $reading_row[] = $fail['fail_message'];
                }
                $reading_row[] = $reading->date_reading;
            }
            if (! $is_first) {
                $reading_rows[] = $reading_row;
            }
        }

        /******************** ТСРВ-24М ********************/
        if ($device_id == 49 || $device_id == 33) {
            if (! $is_first) {
                $date = $arr['ДатаВремя'] ?? '';
                $tnar = legacy_num($arr['Tнар1'] ?? null);
                $t1 = legacy_num($arr['t11'] ?? null);
                $t2 = legacy_num($arr['t12'] ?? null);
                $m1 = legacy_num($arr['M11'] ?? null);
                $m2 = legacy_num($arr['M12'] ?? null);
                $wo = legacy_num($arr['Wтс1'] ?? null);
                $wg = legacy_num($arr['Wгв1'] ?? null);

                $t = strtotime($date);
                if ($hourly) {
                    $date = date('d.m.Y H:i:s', $t);
                } else {
                    $date = date('d.m.Y', $t);
                }
                $vnr = num_format(($tnar / 60), 2, '.', ' ');
                $dt = num_format(($t1 - $t2) / 100, 2, '.', ' ');
                $t1 = num_format($t1 / 100, 2, '.', ' ');
                $t2 = num_format($t2 / 100, 2, '.', ' ');
                $dm = num_format(($m1 - $m2), 3, '.', ' ');
                $m1 = num_format($m1, 3, '.', ' ');
                $m2 = num_format($m2, 3, '.', ' ');
                $wo = num_format($wo, 3, '.', ' ');
                $wg = num_format($wg, 3, '.', ' ');
                // $fail = check_parameters($t1, $t2, $dt, $vnr, $m1, $m2, $dm);
                $fail = ['fail' => 0, 'fail_message' => ''];

                $reading_row[] = $date;
                $reading_row[] = $vnr;
                $reading_row[] = $t1;
                $reading_row[] = $t2;
                $reading_row[] = $dt;
                $reading_row[] = $m1;
                $reading_row[] = $m2;
                $reading_row[] = $dm;
                $reading_row[] = $wo;
                $reading_row[] = $wg;
                $reading_row[] = $reading->ignore_fail;
                if ($reading->ignore_fail) {
                    $reading_row[] = false;
                } else {
                    $reading_row[] = $fail['fail_message'];
                }
                $reading_row[] = $reading->date_reading;
            }
            if (! $is_first) {
                $reading_rows[] = $reading_row;
            }
        }

        $is_first = false;
        $arr_prev = $arr;
    }
    $col_headers[] = 'Проверено';

    return [$date_from, $date_to, $col_headers, $reading_rows];
}

function calc_fail_node(Node $node)
{
    $date_from = time() - (30 * 24 * 60 * 60);
    $date_to = time();
    $readings = $node->daily_readings()->where('date_reading', '>=', $date_from - 24 * 60 * 60)
        ->where('date_reading', '<=', $date_to)->get();

    $device_id = $node->device?->id;

    $arr_prev = [];
    $is_first = true;
    $fail = ['fail' => 0, 'fail_message' => ''];

    foreach ($readings as $reading) {
        $arr = json_decode($reading->data_reading, true) ?: [];

        /******************** ТВ7 ********************/
        if ($device_id == 65) {
            if (! $is_first) {
                $vnr = legacy_num($arr['ВНР_ТВ1'] ?? null);
                $t1 = legacy_num($arr['t1'] ?? null);
                $t2 = legacy_num($arr['t2'] ?? null);
                $dt = legacy_num($arr['dt_ТВ1'] ?? null);
                $m1 = legacy_num($arr['M1'] ?? null);
                $m2 = legacy_num($arr['M2'] ?? null);
                $dm = legacy_num($arr['dM_ТВ1'] ?? null);

                $vnr = num_format($vnr, 2, '.', ' ');
                $t1 = num_format($t1, 2, '.', ' ');
                $t2 = num_format($t2, 2, '.', ' ');
                $dt = num_format($dt, 2, '.', ' ');
                $m1 = num_format($m1, 3, '.', ' ');
                $m2 = num_format($m2, 3, '.', ' ');
                $dm = num_format($dm, 3, '.', ' ');
                $fail = check_parameters($t1, $t2, $dt, $vnr, $m1, $m2, $dm);
                if ($reading->ignore_fail) {
                    $fail['fail'] = false;
                    $fail['fail_message'] = '';
                }
            }
        }

        /******************** ВКТ-7 ********************/
        if ($device_id == 31) {
            if (! $is_first) {
                $vnr = legacy_num($arr['ВНР_Тв1'] ?? null);
                $t1 = legacy_num($arr['t1_Тв1'] ?? null);
                $t2 = legacy_num($arr['t2_Тв1'] ?? null);
                $dt = legacy_num($arr['dt_Тв1'] ?? null);
                $m1 = legacy_num($arr['M1_Тв1'] ?? null);
                $m2 = legacy_num($arr['M2_Тв1'] ?? null);

                $vnr = num_format($vnr, 2, '.', ' ');
                $t1 = num_format($t1 / 100, 2, '.', ' ');
                $t2 = num_format($t2 / 100, 2, '.', ' ');
                $dt = num_format($dt / 100, 2, '.', ' ');
                if ($m1 == '') {
                    $m1 = 0;
                    $m1 = num_format($m1 / 1000, 3, '.', ' ');
                }
                if ($m2 == '') {
                    $m2 = 0;
                    $m2 = num_format($m2 / 1000, 3, '.', ' ');
                }
                $dm = num_format((legacy_num($arr['M1_Тв1'] ?? null) - legacy_num($arr['M2_Тв1'] ?? null)) / 1000, 2, '.', ' ');
                $fail = check_parameters($t1, $t2, $dt, $vnr, $m1, $m2, $dm);
                if ($reading->ignore_fail) {
                    $fail['fail'] = false;
                    $fail['fail_message'] = '';
                }
            }
        }

        /******************** ТСРВ ********************/
        if (is_tsrv_device($device_id)) {
            if (! $is_first) {
                $f = tsrv_fields($device_id);
                $tnar = legacy_num($arr[$f['time']] ?? null);
                $tnar_prev = legacy_num($arr_prev[$f['time']] ?? null);

                $t1 = legacy_num($arr['t1'] ?? null);
                $t2 = legacy_num($arr['t2'] ?? null);
                $m1 = legacy_num($arr[$f['m1']] ?? null);
                $m1_prev = legacy_num($arr_prev[$f['m1']] ?? null);
                $m2 = legacy_num($arr[$f['m2']] ?? null);
                $m2_prev = legacy_num($arr_prev[$f['m2']] ?? null);

                if ($tnar == '') {
                    $tnar = 0;
                }
                if ($tnar_prev == '') {
                    $tnar_prev = 0;
                }
                $vnr = num_format((($tnar - $tnar_prev) / $f['time_divisor']), 2, '.', ' ');
                if ($t1 == '') {
                    $t1 = 0;
                }
                if ($t2 == '') {
                    $t2 = 0;
                }
                $dt = num_format(($t1 - $t2) / 100, 2, '.', '');
                $t1 = num_format($t1 / 100, 2, '.', '');
                $t2 = num_format($t2 / 100, 2, '.', '');
                if ($m1 == '') {
                    $m1 = 0;
                }
                if ($m1_prev == '') {
                    $m1_prev = 0;
                }
                if ($m2 == '') {
                    $m2 = 0;
                }
                if ($m2_prev == '') {
                    $m2_prev = 0;
                }

                $dm = num_format((($m1 - $m1_prev) - ($m2 - $m2_prev)) / $f['mass_divisor'], 3, '.', '');
                $m1 = num_format(($m1 - $m1_prev) / $f['mass_divisor'], 3, '.', '');
                $m2 = num_format(($m2 - $m2_prev) / $f['mass_divisor'], 3, '.', '');
                $fail = check_parameters($t1, $t2, $dt, $vnr, $m1, $m2, $dm);
                if ($reading->ignore_fail) {
                    $fail['fail'] = false;
                    $fail['fail_message'] = '';
                }
            }
        }

        if ($device_id == 49 || $device_id == 33) {
            $fail = ['fail' => 0, 'fail_message' => ''];
        }

        $is_first = false;
        $arr_prev = $arr;
        if ($fail['fail']) {
            break;
        }
    }

    return $fail;
}

function russianMonth($month)
{
    $m = '';
    switch ($month) {
        case 1: $m = 'январь';
            break;
        case 2: $m = 'февраль';
            break;
        case 3: $m = 'март';
            break;
        case 4: $m = 'апрель';
            break;
        case 5: $m = 'май';
            break;
        case 6: $m = 'июнь';
            break;
        case 7: $m = 'июль';
            break;
        case 8: $m = 'август';
            break;
        case 9: $m = 'сентябрь';
            break;
        case 10: $m = 'октябрь';
            break;
        case 11: $m = 'ноябрь';
            break;
        case 12: $m = 'декабрь';
            break;
    }

    return $m;
}

function num_format($number, $decimals = 0, $dec_point = '.', $thousands_sep = ',')
{
    $number = legacy_num($number);

    return number_format($number, $decimals, $dec_point, $thousands_sep);
}

function check_parameters($t1, $t2, $dt, $vnr, $m1, $m2, $dm)
{
    [$t1, $t2, $dt, $vnr, $m1, $m2, $dm] = array_map('legacy_num', [$t1, $t2, $dt, $vnr, $m1, $m2, $dm]);

    if ($fail = ($t1 > 90)) {
        return ['fail' => $fail, 'fail_message' => 'Параметр t1 > 90.'];
    }

    if ($fail = ($t2 > 90)) {
        return ['fail' => $fail, 'fail_message' => 'Параметр t2 > 90.'];
    }

    if ($fail = ($dt < 0)) {
        return ['fail' => $fail, 'fail_message' => 'Параметр dt < 0.'];
    }

    if ($fail = (abs($dt) > 30)) {
        return ['fail' => $fail, 'fail_message' => 'Параметр dt > 25.'];
    }

    if ($fail = (abs($dm) > ($m1 + $m2) * 0.005)) {
        return ['fail' => $fail, 'fail_message' => 'Значение abs($dm) превышает ($m1 + $m2) * 0.005.'];
    }

    if ($fail = ($dm < -0.1)) {
        return ['fail' => $fail, 'fail_message' => 'Параметр dm < -0.1.'];
    }

    if ($fail = ($t1 < 0)) {
        return ['fail' => $fail, 'fail_message' => 'Параметр t1 < 0.0.'];
    }

    if ($fail = ($t2 < 0)) {
        return ['fail' => $fail, 'fail_message' => 'Параметр t2 < 0.0.'];
    }

    if ($fail = (($t1 > $t2) && (($m1 == 0) && ($m2 != 0)))) {
        return ['fail' => $fail, 'fail_message' => 'Отсутствует m1.'];
    }

    if ($fail = (($t1 > $t2) && (($m1 != 0) && ($m2 == 0)))) {
        return ['fail' => $fail, 'fail_message' => 'Отсутствует m2.'];
    }

    if ($fail = (($t1 > $t2) && (($m1 == 0) && ($m2 == 0)))) {
        return ['fail' => $fail, 'fail_message' => 'Отсутствуют m1 и m2.'];
    }

    if ($fail = ($vnr < 8)) {
        return ['fail' => $fail, 'fail_message' => 'ВНР меньше 8.'];
    }

    if ($fail = ($vnr > 24)) {
        return ['fail' => $fail, 'fail_message' => 'ВНР больше 24.'];
    }

    return ['fail' => 0, 'fail_message' => ''];
}
