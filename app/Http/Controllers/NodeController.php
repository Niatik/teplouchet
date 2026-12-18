<?php

namespace App\Http\Controllers;

use App\Models\Node;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NodeController extends Controller
{
    public function index()
    {
        $nodes = Auth::user()->nodes()->with('device')->with('employee')->get();
        foreach ($nodes as $node) {
            $fail = calc_fail_node($node);
            $node['fail_readings'] = $fail['fail'];
            $node['message_reading'] = $node['message_reading'].'. '.$fail['fail_message'];
        }

        return view('node.index', compact('nodes'));
    }

    public function show(Node $node)
    {
        return view('node.show', compact('node'));
    }

    public function updateHourlyRange(Request $request, Node $node): RedirectResponse
    {
        [$date_from, $date_to] = $this->readRange($request, true);

        return redirect()->route('nodes.hourlyreadings', ['node' => $node->mark_hash, 'from' => $date_from, 'to' => $date_to]);
    }

    public function updateDailyRange(Request $request, Node $node): RedirectResponse
    {
        [$date_from, $date_to] = $this->readRange($request, false);

        return redirect()->route('nodes.dailyreadings', ['node' => $node->mark_hash, 'from' => $date_from, 'to' => $date_to]);
    }

    public function getDailyReadings(Request $request, Node $node)
    {
        return $this->readings($request, $node, false);
    }

    public function getHourlyReadings(Request $request, Node $node)
    {
        return $this->readings($request, $node, true);
    }

    private function readings(Request $request, Node $node, bool $is_hourly)
    {
        $request->validate(['from' => 'nullable|integer', 'to' => 'nullable|integer']);

        [$date_from, $date_to, $col_headers, $reading_rows] = calcReadings($node, $request->query('from'), $request->query('to'), $is_hourly);

        return view('node.readings', compact('reading_rows', 'node', 'col_headers', 'date_from', 'date_to', 'is_hourly'));
    }

    public function dailyReport(Request $request, Node $node)
    {
        return $this->report($request, $node, false);
    }

    public function hourlyReport(Request $request, Node $node)
    {
        return $this->report($request, $node, true);
    }

    /**
     * Границы периода из полей date_from / date_to (дд.мм.гггг) в unix-время.
     * Для почасовых данных конец периода — 23:59:59, для суточных — 00:00:00.
     *
     * @return array{0: int, 1: int}
     */
    private function readRange(Request $request, bool $is_hourly): array
    {
        $request->validate([
            'date_from' => 'required|date_format:d.m.Y',
            'date_to' => 'required|date_format:d.m.Y',
        ]);

        $date_from = Carbon::createFromFormat('!d.m.Y', $request->input('date_from'));
        $date_to = Carbon::createFromFormat('!d.m.Y', $request->input('date_to'));
        if ($is_hourly) {
            $date_to->setTime(23, 59, 59);
        }

        return [$date_from->getTimestamp(), $date_to->getTimestamp()];
    }

    public function report(Request $request, Node $node, bool $is_hourly)
    {
        [$date_from, $date_to] = $this->readRange($request, $is_hourly);

        $period = 'за '.russianMonth((int) date('n', $date_from)).' '.date('Y', $date_from).'г.';

        $device_id = $node->device?->id;

        $col_headers_sum = [];
        $reading_rows_sum = [];
        $col_headers = [];
        $reading_rows = [];

        if ($device_id == 31) {
            [$col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows] = $this->report_vkt7($node, $col_headers_sum, $col_headers, $date_from, $reading_rows_sum, $date_to, $reading_rows, $is_hourly);
        }

        if (is_tsrv_device($device_id)) {
            [$col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows] = $this->report_tsrv($node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly);
        }

        if ($device_id == 65) {
            [$col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows] = $this->report_tv7($node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly);
        }

        if ($device_id == 49 || $device_id == 33) {
            [$col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows] = $this->report_tsrv24m($node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly);
        }

        return Pdf::loadView('node.report', compact('reading_rows', 'col_headers', 'reading_rows_sum', 'col_headers_sum', 'period', 'node'))
            ->setPaper('a4', 'landscape')
            ->stream();
    }

    /**
     * @return array
     */
    private function report_vkt7(Node $node, $col_headers_sum, $col_headers, $date_from, $reading_rows_sum, $date_to, $reading_rows, $is_hourly)
    {
        $code = $node->kod_edinic;
        if (! $is_hourly) {
            $col_headers_sum[] = 'Дата';
            $col_headers_sum[] = 'М1, т';
            $col_headers_sum[] = 'М2, т';
            $col_headers_sum[] = 'Qобщ, Гкал';
            $col_headers_sum[] = 'Qг, Гкал';
            $col_headers_sum[] = 'ВНР, ч';
            $col_headers_sum[] = 'ВОС, ч';
        }

        $col_headers[] = 'Дата';
        $col_headers[] = 'ВНР, ч';
        $col_headers[] = 't1, °C';
        $col_headers[] = 't2, °C';
        $col_headers[] = 'Δt, °C';
        $col_headers[] = 'M1, т';
        $col_headers[] = 'M2, т';
        $col_headers[] = 'ΔM, т';
        $col_headers[] = 'Qобщ, Гкал';
        $col_headers[] = 'Qг, Гкал';
        $col_headers[] = 'НС';

        /************ Calculate first result. ************/
        $date_prev = $date_from - (31 * 24 * 60 * 60);
        if ($is_hourly) {
            $readings_prev = $node->hourly_readings()->where('date_reading', '>=', $date_prev)
                ->where('date_reading', '<', $date_from)
                ->orderBy('date_reading', 'desc')->get();
        } else {
            $readings_prev = $node->daily_readings()->where('date_reading', '>=', $date_prev)
                ->where('date_reading', '<', $date_from)
                ->orderBy('date_reading', 'desc')->get();
        }
        if (! $is_hourly) {
            $m1_sum = 0;
            $m2_sum = 0;
            $qo_sum = 0;
            $qg_sum = 0;
            $vnr_sum = 0;
            $vos_sum = 0;
            $reading_row_sum = [];
        }

        $vnr_total = 0;
        $t1_total = 0;
        $t2_total = 0;
        $dt_total = 0;
        $m1_total = 0;
        $m2_total = 0;
        $dm_total = 0;
        $qo_total = 0;
        $qg_total = 0;
        $num_records = 0;

        if (! $is_hourly) {
            foreach ($readings_prev as $reading) {
                $arr = json_decode($reading->data_reading, true) ?: [];
                if ($arr['Qо_Тв1_итог'] ?? null) {
                    $m1_sum = $m1_sum + legacy_num($arr['M1_Тв1_итог'] ?? null);
                    $m2_sum = $m2_sum + legacy_num($arr['M2_Тв1_итог'] ?? null);
                    $qo_sum = $qo_sum + legacy_num($arr['Qо_Тв1_итог'] ?? null);
                    $qg_sum = $qg_sum + legacy_num($arr['Qг_Тв1_итог'] ?? null);
                    $vnr_sum = $vnr_sum + legacy_num($arr['ВНР_Тв1_итог'] ?? null);
                    $vos_sum = $vos_sum + legacy_num($arr['ВОС_Тв1_итог'] ?? null);
                    break;
                }
                $m1_sum = $m1_sum + legacy_num($arr['M1_Тв1'] ?? null);
                $m2_sum = $m2_sum + legacy_num($arr['M2_Тв1'] ?? null);
                $qo_sum = $qo_sum + legacy_num($arr['Qо_Тв1'] ?? null);
                $qg_sum = $qg_sum + legacy_num($arr['Qг_Тв1'] ?? null);
                $vnr_sum = $vnr_sum + legacy_num($arr['ВНР_Тв1'] ?? null);
                $vos_sum = $vos_sum + legacy_num($arr['ВОС_Тв1'] ?? null);
            }

            if ($code == 3) {
                $reading_row_sum[] = date('d.m.Y', $date_from - 24 * 60 * 60);
                $reading_row_sum[] = num_format($m1_sum / 1000, 3, ',', ' ');
                $reading_row_sum[] = num_format($m2_sum / 1000, 3, ',', ' ');
                $reading_row_sum[] = num_format($qo_sum / 10000, 3, ',', ' ');
                $reading_row_sum[] = num_format($qg_sum / 10000, 3, ',', ' ');
                $reading_row_sum[] = num_format($vnr_sum, 3, ',', ' ');
                $reading_row_sum[] = num_format($vos_sum, 3, ',', ' ');
            } else {
                $reading_row_sum[] = date('d.m.Y', $date_from - 24 * 60 * 60);
                $reading_row_sum[] = num_format($m1_sum / 100, 3, ',', ' ');
                $reading_row_sum[] = num_format($m2_sum / 100, 3, ',', ' ');
                $reading_row_sum[] = num_format($qo_sum / 1000, 3, ',', ' ');
                $reading_row_sum[] = num_format($qg_sum / 1000, 3, ',', ' ');
                $reading_row_sum[] = num_format($vnr_sum, 3, ',', ' ');
                $reading_row_sum[] = num_format($vos_sum, 3, ',', ' ');
            }

            $reading_rows_sum[] = $reading_row_sum;
            $reading_row_sum = [];
        }
        /************ Finish calculate first result ************/

        if ($is_hourly) {
            $readings = $node->hourly_readings()->where('date_reading', '>=', $date_from)
                ->where('date_reading', '<=', $date_to)->get();
        } else {
            $readings = $node->daily_readings()->where('date_reading', '>=', $date_from)
                ->where('date_reading', '<=', $date_to)->get();
        }
        foreach ($readings as $reading) {
            $arr = json_decode($reading->data_reading, true) ?: [];
            $reading_row = [];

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
            $vos = legacy_num($arr['ВОС_Тв1'] ?? null);

            $vnr_total = $vnr_total + $vnr;
            $t1_total = $t1_total + $t1;
            $t2_total = $t2_total + $t2;
            $dt_total = $dt_total + $dt;
            $m1_total = $m1_total + $m1;
            $m2_total = $m2_total + $m2;
            $dm_total = $dm_total + ((legacy_num($arr['M1_Тв1'] ?? null) - legacy_num($arr['M2_Тв1'] ?? null)) / 1000);
            $qo_total = $qo_total + $qo;
            $qg_total = $qg_total + $qg;
            $num_records++;

            if (! $is_hourly) {
                $m1_sum = $m1_sum + $m1;
                $m2_sum = $m2_sum + $m2;
                $qo_sum = $qo_sum + $qo;
                $qg_sum = $qg_sum + $qg;
                $vnr_sum = $vnr_sum + $vnr;
                $vos_sum = $vos_sum + $vos;
            }

            $t = strtotime("$date");
            if ($is_hourly) {
                $date = date('d.m.Y H:i:s', $t);
            } else {
                $date = date('d.m.Y', $t);
            }
            $vnr = num_format($vnr, 2, ',', ' ');
            $t1 = num_format($t1 / 100, 2, ',', ' ');
            $t2 = num_format($t2 / 100, 2, ',', ' ');
            $dt = num_format($dt / 100, 2, ',', ' ');
            if ($code == 3) {
                $m1 = num_format($m1 / 1000, 3, ',', ' ');
                $m2 = num_format($m2 / 1000, 3, ',', ' ');
                $dm = num_format((legacy_num($arr['M1_Тв1'] ?? null) - legacy_num($arr['M2_Тв1'] ?? null)) / 1000, 2, ',', ' ');
                $qo = num_format($qo / 10000, 2, ',', ' ');
                $qg = num_format($qg / 10000, 2, ',', ' ');
            } else {
                $m1 = num_format($m1 / 100, 3, ',', ' ');
                $m2 = num_format($m2 / 100, 3, ',', ' ');
                $dm = num_format((legacy_num($arr['M1_Тв1'] ?? null) - legacy_num($arr['M2_Тв1'] ?? null)) / 100, 2, ',', ' ');
                $qo = num_format($qo / 1000, 2, ',', ' ');
                $qg = num_format($qg / 1000, 2, ',', ' ');
            }

            $fail = (legacy_num($t1) > 90) || (legacy_num($t2) > 90) || (legacy_num($dt) < 0) || (legacy_num($vnr) != 24) || (abs(legacy_num($dm)) > (legacy_num($m1) + legacy_num($m2)) * 0.04) ||
                (legacy_num($t1) < 0) || (legacy_num($t2) < 0);
            $fail2 = ($t1 > $t2) && (legacy_num($m1) == 0) && (legacy_num($m2) == 0);
            $fail = $fail || $fail2;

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
            $reading_row[] = ($ns != 32) ? '*' : '';
            if ($reading->ignore_fail) {
                $reading_row[] = false;
            } else {
                $reading_row[] = $fail;
            }

            $reading_rows[] = $reading_row;
        }

        if ($num_records) {
            $reading_row = [];
            $reading_row[] = 'Среднее:';
            $reading_row[] = '';
            $reading_row[] = num_format(($t1_total / $num_records) / 100, 2, ',', ' ');
            $reading_row[] = num_format(($t2_total / $num_records) / 100, 2, ',', ' ');
            $reading_row[] = num_format(($dt_total / $num_records) / 100, 2, ',', ' ');
            if ($code == 3) {
                $reading_row[] = num_format(($m1_total / $num_records) / 1000, 3, ',', ' ');
                $reading_row[] = num_format(($m2_total / $num_records) / 1000, 3, ',', ' ');
                $reading_row[] = num_format(($dm_total / $num_records) / 1000, 2, ',', ' ');
                $reading_row[] = num_format(($qo_total / $num_records) / 10000, 2, ',', ' ');
                $reading_row[] = num_format(($qg_total / $num_records) / 10000, 2, ',', ' ');
            } else {
                $reading_row[] = num_format(($m1_total / $num_records) / 100, 3, ',', ' ');
                $reading_row[] = num_format(($m2_total / $num_records) / 100, 3, ',', ' ');
                $reading_row[] = num_format(($dm_total / $num_records) / 100, 2, ',', ' ');
                $reading_row[] = num_format(($qo_total / $num_records) / 1000, 2, ',', ' ');
                $reading_row[] = num_format(($qg_total / $num_records) / 1000, 2, ',', ' ');
            }
            $reading_row[] = '';
            $reading_row[] = '';
            $reading_rows[] = $reading_row;
            $reading_row = [];
            $reading_row[] = 'Итого:';
            $reading_row[] = num_format($vnr_total, 2, ',', ' ');
            $reading_row[] = '';
            $reading_row[] = '';
            $reading_row[] = '';
            if ($code == 3) {
                $reading_row[] = num_format($m1_total / 1000, 3, ',', ' ');
                $reading_row[] = num_format($m2_total / 1000, 3, ',', ' ');
                $reading_row[] = num_format($dm_total / 1000, 2, ',', ' ');
                $reading_row[] = num_format($qo_total / 10000, 2, ',', ' ');
                $reading_row[] = num_format($qg_total / 10000, 2, ',', ' ');
            } else {
                $reading_row[] = num_format($m1_total / 100, 3, ',', ' ');
                $reading_row[] = num_format($m2_total / 100, 3, ',', ' ');
                $reading_row[] = num_format($dm_total / 100, 2, ',', ' ');
                $reading_row[] = num_format($qo_total / 1000, 2, ',', ' ');
                $reading_row[] = num_format($qg_total / 1000, 2, ',', ' ');
            }
            $reading_row[] = '';
            $reading_row[] = '';
            $reading_rows[] = $reading_row;
        }

        if (! $is_hourly) {
            $reading_row_sum[] = date('d.m.Y', $date_to);
            if ($code == 3) {
                $reading_row_sum[] = num_format($m1_sum / 1000, 3, ',', ' ');
                $reading_row_sum[] = num_format($m2_sum / 1000, 3, ',', ' ');
                $reading_row_sum[] = num_format($qo_sum / 10000, 3, ',', ' ');
                $reading_row_sum[] = num_format($qg_sum / 10000, 3, ',', ' ');
            } else {
                $reading_row_sum[] = num_format($m1_sum / 100, 3, ',', ' ');
                $reading_row_sum[] = num_format($m2_sum / 100, 3, ',', ' ');
                $reading_row_sum[] = num_format($qo_sum / 1000, 3, ',', ' ');
                $reading_row_sum[] = num_format($qg_sum / 1000, 3, ',', ' ');
            }
            $reading_row_sum[] = num_format($vnr_sum, 3, ',', ' ');
            $reading_row_sum[] = num_format($vos_sum, 3, ',', ' ');

            $reading_rows_sum[] = $reading_row_sum;
        }

        return [$col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows];
    }

    /**
     * @return array
     */
    private function report_tsrv(Node $node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly)
    {
        $f = tsrv_fields($node->device?->id);

        if (! $is_hourly) {
            $col_headers_sum[] = 'Дата';
            $col_headers_sum[] = 'М1, т';
            $col_headers_sum[] = 'М2, т';
            $col_headers_sum[] = 'W, Гкал';
            $col_headers_sum[] = 'Время н.с., ч';
        }

        $col_headers[] = 'Дата';
        $col_headers[] = 'ВНР, ч';
        $col_headers[] = 't1, °C';
        $col_headers[] = 't2, °C';
        $col_headers[] = 'Δt, °C';
        $col_headers[] = 'M1, т';
        $col_headers[] = 'M2, т';
        $col_headers[] = 'ΔM, т';
        $col_headers[] = 'W, Гкал';

        $vnr_total = 0;
        $t1_total = 0;
        $t2_total = 0;
        $dt_total = 0;
        $m1_total = 0;
        $m2_total = 0;
        $dm_total = 0;
        $w_total = 0;
        $num_records = 0;

        $date_from = $date_from - 24 * 60 * 60;
        if ($is_hourly) {
            $readings = $node->hourly_readings()->where('date_reading', '>=', $date_from)
                ->where('date_reading', '<=', $date_to)->get();
        } else {
            $readings = $node->daily_readings()->where('date_reading', '>=', $date_from)
                ->where('date_reading', '<=', $date_to)->get();
        }
        $is_first = true;
        $arr_prev = [];
        if (! $is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[0]->data_reading, true);
                $date = $arr['ДатаВремя'] ?? '';
                $t = strtotime($date);
                $m1_sum = legacy_num($arr[$f['m1']] ?? null);
                $m2_sum = legacy_num($arr[$f['m2']] ?? null);
                $vns_sum = legacy_num($arr[$f['downtime']] ?? null);
                $w_sum = legacy_num($arr[$f['heat']] ?? null);

                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($m1_sum / $f['mass_divisor'], 3, ',', ' ');
                $reading_row_sum[] = num_format($m2_sum / $f['mass_divisor'], 3, ',', ' ');
                $reading_row_sum[] = num_format($w_sum / $f['heat_divisor'], 3, ',', ' ');
                $reading_row_sum[] = num_format($vns_sum / $f['downtime_divisor'], 2, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }
        foreach ($readings as $reading) {
            $reading_row = [];
            $arr = json_decode($reading->data_reading, true) ?: [];
            if (! $is_first) {
                $date = $arr['ДатаВремя'] ?? '';
                $tnar = legacy_num($arr[$f['time']] ?? null);
                $tnar_prev = legacy_num($arr_prev[$f['time']] ?? null);
                $t1 = legacy_num($arr['t1'] ?? null);
                $t2 = legacy_num($arr['t2'] ?? null);
                $m1 = legacy_num($arr[$f['m1']] ?? null);
                $m1_prev = legacy_num($arr_prev[$f['m1']] ?? null);
                $m2 = legacy_num($arr[$f['m2']] ?? null);
                $m2_prev = legacy_num($arr_prev[$f['m2']] ?? null);
                $w = legacy_num($arr[$f['heat']] ?? null);
                $w_prev = legacy_num($arr_prev[$f['heat']] ?? null);

                $t = strtotime($date);
                if ($is_hourly) {
                    $date = date('d.m.Y H:i:s', $t);
                } else {
                    $date = date('d.m.Y', $t);
                }
                $vnr_total = $vnr_total + (($tnar - $tnar_prev) / $f['time_divisor']);
                $t1_total = $t1_total + ($t1 / 100);
                $t2_total = $t2_total + ($t2 / 100);
                $dt_total = $dt_total + (($t1 - $t2) / 100);
                $m1_total = $m1_total + (($m1 - $m1_prev) / $f['mass_divisor']);
                $m2_total = $m2_total + (($m2 - $m2_prev) / $f['mass_divisor']);
                $dm_total = $dm_total + ((($m1 - $m1_prev) - ($m2 - $m2_prev)) / $f['mass_divisor']);
                $w_total = $w_total + (($w - $w_prev) / $f['heat_divisor']);
                $num_records++;

                $vnr = num_format((($tnar - $tnar_prev) / $f['time_divisor']), 2, ',', ' ');
                $dt = num_format(($t1 - $t2) / 100, 2, ',', ' ');
                $t1 = num_format($t1 / 100, 2, ',', ' ');
                $t2 = num_format($t2 / 100, 2, ',', ' ');
                $dm = num_format((($m1 - $m1_prev) - ($m2 - $m2_prev)) / $f['mass_divisor'], 3, ',', ' ');
                $m1 = num_format(($m1 - $m1_prev) / $f['mass_divisor'], 3, ',', ' ');
                $m2 = num_format(($m2 - $m2_prev) / $f['mass_divisor'], 3, ',', ' ');
                $w = num_format(($w - $w_prev) / $f['heat_divisor'], 3, ',', ' ');

                $fail = (legacy_num($t1) > 90) || (legacy_num($t2) > 90) || (legacy_num($dt) < 0) || (legacy_num($vnr) != 24) || (abs(legacy_num($dm)) > (legacy_num($m1) + legacy_num($m2)) * 0.04) ||
                    (legacy_num($t1) < 0) || (legacy_num($t2) < 0);
                $fail2 = ($t1 > $t2) && (legacy_num($m1) == 0) && (legacy_num($m2) == 0);
                $fail = $fail || $fail2;

                $reading_row[] = $date;
                $reading_row[] = $vnr;
                $reading_row[] = $t1;
                $reading_row[] = $t2;
                $reading_row[] = $dt;
                $reading_row[] = $m1;
                $reading_row[] = $m2;
                $reading_row[] = $dm;
                $reading_row[] = $w;
                if ($reading->ignore_fail) {
                    $reading_row[] = false;
                } else {
                    $reading_row[] = $fail;
                }
            }
            if (! $is_first) {
                $reading_rows[] = $reading_row;
            }
            $is_first = false;
            $arr_prev = $arr;
        }

        if ($num_records) {
            $reading_row = [];
            $reading_row[] = 'Среднее:';
            $reading_row[] = '';
            $reading_row[] = num_format($t1_total / $num_records, 2, ',', ' ');
            $reading_row[] = num_format($t2_total / $num_records, 2, ',', ' ');
            $reading_row[] = num_format($dt_total / $num_records, 2, ',', ' ');
            $reading_row[] = num_format($m1_total / $num_records, 3, ',', ' ');
            $reading_row[] = num_format($m2_total / $num_records, 3, ',', ' ');
            $reading_row[] = num_format($dm_total / $num_records, 3, ',', ' ');
            $reading_row[] = num_format($w_total / $num_records, 3, ',', ' ');
            $reading_row[] = '';
            $reading_rows[] = $reading_row;
            $reading_row = [];
            $reading_row[] = 'Итого:';
            $reading_row[] = num_format($vnr_total, 2, ',', ' ');
            $reading_row[] = '';
            $reading_row[] = '';
            $reading_row[] = '';
            $reading_row[] = num_format($m1_total, 3, ',', ' ');
            $reading_row[] = num_format($m2_total, 3, ',', ' ');
            $reading_row[] = num_format($dm_total, 3, ',', ' ');
            $reading_row[] = num_format($w_total, 3, ',', ' ');
            $reading_row[] = '';
            $reading_rows[] = $reading_row;
        }

        if (! $is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[count($readings) - 1]->data_reading, true);
                $date = $arr['ДатаВремя'] ?? '';
                $t = strtotime($date);
                $m1_sum = legacy_num($arr[$f['m1']] ?? null);
                $m2_sum = legacy_num($arr[$f['m2']] ?? null);
                $vns_sum = legacy_num($arr[$f['downtime']] ?? null);
                $w_sum = legacy_num($arr[$f['heat']] ?? null);

                $reading_row_sum = [];
                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($m1_sum / $f['mass_divisor'], 3, ',', ' ');
                $reading_row_sum[] = num_format($m2_sum / $f['mass_divisor'], 3, ',', ' ');
                $reading_row_sum[] = num_format($w_sum / $f['heat_divisor'], 3, ',', ' ');
                $reading_row_sum[] = num_format($vns_sum / $f['downtime_divisor'], 2, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }

        return [$col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows];
    }

    /**
     * @return array
     */
    private function report_tv7(Node $node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly)
    {
        if (! $is_hourly) {
            $col_headers_sum[] = 'Дата';
            $col_headers_sum[] = 'Qтв, Гкал';
            $col_headers_sum[] = 'Qг, Гкал';
            $col_headers_sum[] = 'ВОС, ч';
        }

        $col_headers[] = 'Дата';
        $col_headers[] = 'ВНР, ч';
        $col_headers[] = 'tx, °C';
        $col_headers[] = 't1, °C';
        $col_headers[] = 't2, °C';
        $col_headers[] = 'Δt, °C';
        $col_headers[] = 'M1, т';
        $col_headers[] = 'M2, т';
        $col_headers[] = 'ΔM, т';
        $col_headers[] = 'Qтв, Гкал';
        $col_headers[] = 'Qг, Гкал';

        $vnr_total = 0;
        $th_total = 0;
        $t1_total = 0;
        $t2_total = 0;
        $dt_total = 0;
        $m1_total = 0;
        $m2_total = 0;
        $dm_total = 0;
        $qtv_total = 0;
        $qg_total = 0;
        $num_records = 0;

        $date_from = $date_from - 24 * 60 * 60;
        if ($is_hourly) {
            $readings = $node->hourly_readings()->where('date_reading', '>=', $date_from)
                ->where('date_reading', '<=', $date_to)->get();
        } else {
            $readings = $node->daily_readings()->where('date_reading', '>=', $date_from)
                ->where('date_reading', '<=', $date_to)->get();
        }

        $is_first = true;
        if (! $is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[0]->data_reading, true);
                $date = $arr['ДатаВремя'] ?? '';
                $t = strtotime($date);
                $qtv_sum = legacy_num($arr['Qтв_ТВ1_итог'] ?? null);
                $qg_sum = legacy_num($arr['Qг_ТВ1_итог'] ?? null);
                $vos_sum = legacy_num($arr['ВОС_ТВ1_итог'] ?? null);

                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($qtv_sum / 4.187605, 3, ',', ' ');
                $reading_row_sum[] = num_format($qg_sum / 4.187605, 3, ',', ' ');
                $reading_row_sum[] = num_format($vos_sum, 2, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }
        foreach ($readings as $reading) {
            $arr = json_decode($reading->data_reading, true) ?: [];
            $reading_row = [];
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

                $vnr_total = $vnr_total + $vnr;
                $th_total = $th_total + $th;
                $t1_total = $t1_total + $t1;
                $t2_total = $t2_total + $t2;
                $dt_total = $dt_total + $dt;
                $m1_total = $m1_total + $m1;
                $m2_total = $m2_total + $m2;
                $dm_total = $dm_total + $dm;
                $qtv_total = $qtv_total + ($qtv / 4.187605);
                $qg_total = $qg_total + ($qg / 4.187605);
                $num_records++;

                $t = strtotime("$date");
                if ($is_hourly) {
                    $date = date('d.m.Y H:i:s', $t);
                } else {
                    $date = date('d.m.Y', $t);
                }
                $vnr = num_format($vnr, 2, ',', ' ');
                $th = num_format($th, 2, ',', ' ');
                $t1 = num_format($t1, 2, ',', ' ');
                $t2 = num_format($t2, 2, ',', ' ');
                $dt = num_format($dt, 2, ',', ' ');
                $m1 = num_format($m1, 3, ',', ' ');
                $m2 = num_format($m2, 3, ',', ' ');
                $dm = num_format($dm, 3, ',', ' ');
                $qtv = num_format($qtv / 4.187605, 3, ',', ' ');
                $qg = num_format($qg / 4.187605, 3, ',', ' ');

                $fail = (legacy_num($t1) > 90) || (legacy_num($t2) > 90) || (legacy_num($dt) < 0) || (legacy_num($vnr) != 24) || (abs(legacy_num($dm)) > (legacy_num($m1) + legacy_num($m2)) * 0.04) ||
                    (legacy_num($t1) < 0) || (legacy_num($t2) < 0);
                $fail2 = ($t1 > $t2) && (legacy_num($m1) == 0) && (legacy_num($m2) == 0);
                $fail = $fail || $fail2;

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
                if ($reading->ignore_fail) {
                    $reading_row[] = false;
                } else {
                    $reading_row[] = $fail;
                }

                $reading_rows[] = $reading_row;
            }
            $is_first = false;
        }

        if ($num_records) {
            $reading_row = [];
            $reading_row[] = 'Среднее:';
            $reading_row[] = '';
            $reading_row[] = num_format($th_total / $num_records, 2, ',', ' ');
            $reading_row[] = num_format($t1_total / $num_records, 2, ',', ' ');
            $reading_row[] = num_format($t2_total / $num_records, 2, ',', ' ');
            $reading_row[] = num_format($dt_total / $num_records, 2, ',', ' ');
            $reading_row[] = num_format($m1_total / $num_records, 3, ',', ' ');
            $reading_row[] = num_format($m2_total / $num_records, 3, ',', ' ');
            $reading_row[] = num_format($dm_total / $num_records, 3, ',', ' ');
            $reading_row[] = num_format($qtv_total / $num_records, 3, ',', ' ');
            $reading_row[] = num_format($qg_total / $num_records, 3, ',', ' ');
            $reading_row[] = '';
            $reading_rows[] = $reading_row;
            $reading_row = [];
            $reading_row[] = 'Итого:';
            $reading_row[] = num_format($vnr_total, 2, ',', ' ');
            $reading_row[] = '';
            $reading_row[] = '';
            $reading_row[] = '';
            $reading_row[] = '';
            $reading_row[] = num_format($m1_total, 3, ',', ' ');
            $reading_row[] = num_format($m2_total, 3, ',', ' ');
            $reading_row[] = num_format($dm_total, 3, ',', ' ');
            $reading_row[] = num_format($qtv_total, 3, ',', ' ');
            $reading_row[] = num_format($qg_total, 3, ',', ' ');
            $reading_row[] = '';
            $reading_rows[] = $reading_row;
        }

        if (! $is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[count($readings) - 1]->data_reading, true);
                $date = $arr['ДатаВремя'] ?? '';
                $t = strtotime($date);
                $qtv_sum = legacy_num($arr['Qтв_ТВ1_итог'] ?? null);
                $qg_sum = legacy_num($arr['Qг_ТВ1_итог'] ?? null);
                $vos_sum = legacy_num($arr['ВОС_ТВ1_итог'] ?? null);

                $reading_row_sum = [];
                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($qtv_sum / 4.187605, 3, ',', ' ');
                $reading_row_sum[] = num_format($qg_sum / 4.187605, 3, ',', ' ');
                $reading_row_sum[] = num_format($vos_sum, 2, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }

        return [$col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows];
    }

    /**
     * @return array
     */
    private function report_tsrv24m(Node $node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly)
    {
        if (! $is_hourly) {
            $col_headers_sum[] = 'Дата';
            $col_headers_sum[] = 'Wтс, Гкал';
            $col_headers_sum[] = 'Wгв, Гкал';
            $col_headers_sum[] = 'Mтс, т';
        }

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

        $vnr_total = 0;
        $t1_total = 0;
        $t2_total = 0;
        $dt_total = 0;
        $m1_total = 0;
        $m2_total = 0;
        $dm_total = 0;
        $wo_total = 0;
        $wg_total = 0;
        $num_records = 0;

        $date_from = $date_from - 24 * 60 * 60;
        if ($is_hourly) {
            $readings = $node->hourly_readings()->where('date_reading', '>=', $date_from)
                ->where('date_reading', '<=', $date_to)->get();
        } else {
            $readings = $node->daily_readings()->where('date_reading', '>=', $date_from)
                ->where('date_reading', '<=', $date_to)->get();
        }
        $is_first = true;
        if (! $is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[0]->data_reading, true);
                $date = $arr['ДатаВремя'] ?? '';
                $t = strtotime($date);
                $wo_sum = legacy_num($arr['Wтс1'] ?? null);
                $wg_sum = legacy_num($arr['Wгв1'] ?? null);
                $mo_sum = legacy_num($arr['M11'] ?? null) - legacy_num($arr['M12'] ?? null);

                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($wo_sum, 3, ',', ' ');
                $reading_row_sum[] = num_format($wg_sum, 3, ',', ' ');
                $reading_row_sum[] = num_format($mo_sum, 3, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }
        foreach ($readings as $reading) {
            $reading_row = [];
            $arr = json_decode($reading->data_reading, true) ?: [];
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
                if ($is_hourly) {
                    $date = date('d.m.Y H:i:s', $t);
                } else {
                    $date = date('d.m.Y', $t);
                }
                $vnr_total = $vnr_total + $tnar / 60;
                $t1_total = $t1_total + ($t1 / 100);
                $t2_total = $t2_total + ($t2 / 100);
                $dt_total = $dt_total + (($t1 - $t2) / 100);
                $m1_total = $m1_total + $m1;
                $m2_total = $m2_total + $m2;
                $dm_total = $dm_total + ($m1 - $m2);
                $wo_total = $wo_total + $wo;
                $wg_total = $wg_total + $wg;
                $num_records++;

                $vnr = num_format($tnar / 60, 2, ',', ' ');
                $dt = num_format(($t1 - $t2) / 100, 2, ',', ' ');
                $t1 = num_format($t1 / 100, 2, ',', ' ');
                $t2 = num_format($t2 / 100, 2, ',', ' ');
                $dm = num_format($m1 - $m2, 3, ',', ' ');
                $m1 = num_format($m1, 3, ',', ' ');
                $m2 = num_format($m2, 3, ',', ' ');
                $wo = num_format($wo, 3, ',', ' ');
                $wg = num_format($wg, 3, ',', ' ');

                // $fail = (legacy_num($t1) > 90) || (legacy_num($t2) > 90) || (legacy_num($dt) < 0) || (legacy_num($vnr) != 24) || (abs(legacy_num($dm)) > (legacy_num($m1) + legacy_num($m2)) * 0.04) ||
                //    (legacy_num($t1) < 0) || (legacy_num($t2) < 0);
                // $fail2 = ($t1 > $t2) && (legacy_num($m1) == 0) && (legacy_num($m2) == 0);
                // $fail = $fail || $fail2;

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
                $reading_row[] = false;
                // if ($reading->ignore_fail) {
                //    $reading_row[] = false;
                // } else {
                //    $reading_row[] = $fail;
                // }
            }
            if (! $is_first) {
                $reading_rows[] = $reading_row;
            }
            $is_first = false;
        }

        if ($num_records) {
            $reading_row = [];
            $reading_row[] = 'Среднее:';
            $reading_row[] = '';
            $reading_row[] = num_format($t1_total / $num_records, 2, ',', ' ');
            $reading_row[] = num_format($t2_total / $num_records, 2, ',', ' ');
            $reading_row[] = num_format($dt_total / $num_records, 2, ',', ' ');
            $reading_row[] = num_format($m1_total / $num_records, 3, ',', ' ');
            $reading_row[] = num_format($m2_total / $num_records, 3, ',', ' ');
            $reading_row[] = num_format($dm_total / $num_records, 3, ',', ' ');
            $reading_row[] = num_format($wo_total / $num_records, 3, ',', ' ');
            $reading_row[] = num_format($wg_total / $num_records, 3, ',', ' ');
            $reading_row[] = '';
            $reading_rows[] = $reading_row;
            $reading_row = [];
            $reading_row[] = 'Итого:';
            $reading_row[] = num_format($vnr_total, 2, ',', ' ');
            $reading_row[] = '';
            $reading_row[] = '';
            $reading_row[] = '';
            $reading_row[] = num_format($m1_total, 3, ',', ' ');
            $reading_row[] = num_format($m2_total, 3, ',', ' ');
            $reading_row[] = num_format($dm_total, 3, ',', ' ');
            $reading_row[] = num_format($wo_total, 3, ',', ' ');
            $reading_row[] = num_format($wg_total, 3, ',', ' ');
            $reading_row[] = '';
            $reading_rows[] = $reading_row;
        }

        if (! $is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[count($readings) - 1]->data_reading, true);
                $date = $arr['ДатаВремя'] ?? '';
                $t = strtotime($date);
                $m1_sum = legacy_num($arr['M11'] ?? null);
                $m2_sum = legacy_num($arr['M12'] ?? null);
                $wo_sum = legacy_num($arr['Wтс1'] ?? null);
                $wg_sum = legacy_num($arr['Wгв1'] ?? null);

                $reading_row_sum = [];
                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($wo_sum, 3, ',', ' ');
                $reading_row_sum[] = num_format($wg_sum, 3, ',', ' ');
                $reading_row_sum[] = num_format($m1_sum - $m2_sum, 3, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }

        return [$col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows];
    }
}
