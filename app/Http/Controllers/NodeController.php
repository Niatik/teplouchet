<?php namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Redirect;
use App\Node;

class NodeController extends Controller
{

	/**
	 * Display a listing of the resource.
	 *
	 * @return Response
	 */
	public function index()
	{
		$user = Auth::user();
		$nodes = $user->nodes()->with('device')->with('employee')->get();
        foreach ($nodes as $node) {
            $fail = calc_fail_node($node);
            $node['fail_readings'] = $fail['fail'];
            $node['message_reading'] = $node['message_reading'] + $fail['fail_message'];
        }
		return view('node.index', compact('nodes'));
	}

	/**
	 * Display the specified resource.
	 *
	 * @param  int $id
	 * @return Response
	 */
	public function show(Request $request, Node $node)
	{

		return view("node.show", compact('node'));
	}

	public function updateHourlyRange(Node $node)
	{
		$input = Input::all();
		$date_from = $input['date_from'];
		$date_to = $input['date_to'];
		$day = substr($date_from, 0, 2);
		$month = substr($date_from, 3, 2);
		$year = substr($date_from, 6, 4);
		$date_from = mktime(0, 0, 0, $month, $day, $year);
		$day = substr($date_to, 0, 2);
		$month = substr($date_to, 3, 2);
		$year = substr($date_to, 6, 4);
		$date_to = mktime(23, 59, 59, $month, $day, $year);
		return Redirect::route('nodes.hourlyreadings', array('nodes' => $node->mark_hash, 'from' => $date_from, 'to' => $date_to));
	}

    public function updateDailyRange(Node $node)
    {
        $input = Input::all();
        $date_from = $input['date_from'];
        $date_to = $input['date_to'];
        $day = substr($date_from, 0, 2);
        $month = substr($date_from, 3, 2);
        $year = substr($date_from, 6, 4);
        $date_from = mktime(0, 0, 0, $month, $day, $year);
        $day = substr($date_to, 0, 2);
        $month = substr($date_to, 3, 2);
        $year = substr($date_to, 6, 4);
        $date_to = mktime(0, 0, 0, $month, $day, $year);
        return Redirect::route('nodes.dailyreadings', array('nodes' => $node->mark_hash, 'from' => $date_from, 'to' => $date_to));
    }


    public function getDailyReadings(Request $request, Node $node)
    {
        $is_hourly = false;
        $date_from = $request->get('from');
        $date_to = $request->get('to');

        list($date_from, $date_to, $col_headers, $reading_rows) = calcReadings($node, $date_from, $date_to, $is_hourly);

        return view("node.readings", compact('reading_rows', 'node', 'col_headers', 'date_from', 'date_to', 'is_hourly'));
    }

	public function getHourlyReadings(Request $request, Node $node)
	{
        $is_hourly = true;
		$date_from = $request->get('from');
		$date_to = $request->get('to');

		list($date_from, $date_to, $col_headers, $reading_rows) = calcReadings($node, $date_from, $date_to, $is_hourly);

		return view("node.readings", compact('reading_rows', 'node', 'col_headers', 'date_from', 'date_to', 'is_hourly'));
	}

	public function dailyReport(Node $node)
    {
        return $this->report($node, false);
    }

    public function hourlyReport(Node $node)
    {
        return $this->report($node, true);
    }

	public function report(Node $node, $is_hourly)
	{
		$input = Input::all();
		$date_from = $input['date_from'];
		$date_to = $input['date_to'];
		$day = substr($date_from, 0, 2);
		$month = substr($date_from, 3, 2);
		$year = substr($date_from, 6, 4);
		$period = 'за ' . russianMonth($month) . ' ' . $year . 'г.';
		$date_from = mktime(0, 0, 0, $month, $day, $year);
		$day = substr($date_to, 0, 2);
		$month = substr($date_to, 3, 2);
		$year = substr($date_to, 6, 4);
		if ($is_hourly)
        {
            $date_to = mktime(23, 59, 59, $month, $day, $year);
        } else {
            $date_to = mktime(0, 0, 0, $month, $day, $year);
        }

		$device_id = $node->device['id'];

		$col_headers_sum = [];
		$reading_rows_sum = [];
		$col_headers = [];
		$reading_rows = [];

		if ($device_id == 31) {
			list($col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows) = $this->report_vkt7($node, $col_headers_sum, $col_headers, $date_from, $reading_rows_sum, $date_to, $reading_rows, $is_hourly);
		}

		if ($device_id == 10 || $device_id == 41) {
			list($col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows) = $this->report_tsrv($node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly);
		}

		if ($device_id == 65) {
			list($col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows) = $this->report_tv7($node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly);
		}

		if ($device_id == 49 || $device_id == 33) {
            list($col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows) = $this->report_tsrv24m($node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly);
        }

		$pdf = \PDF::loadView("node.report", compact('reading_rows', 'col_headers', 'reading_rows_sum', 'col_headers_sum', 'period', 'node', 'fail'), [], 'UTF-8')->setPaper('a4')->setOrientation('landscape');
		return $pdf->stream();
		return view("node.report", compact('reading_rows', 'col_headers', 'reading_rows_sum', 'col_headers_sum', 'period', 'node', 'fail'));

	}

	/**
	 * @param Node $node
	 * @param $col_headers_sum
	 * @param $col_headers
	 * @param $date_from
	 * @param $reading_rows_sum
	 * @param $date_to
	 * @param $reading_rows
	 * @return array
	 */
	private function report_vkt7(Node $node, $col_headers_sum, $col_headers, $date_from, $reading_rows_sum, $date_to, $reading_rows, $is_hourly)
    {
        $code = $node->kod_edinic;
        if (!$is_hourly) {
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
        $col_headers[] = 't1, &deg;C';
        $col_headers[] = 't2, &deg;C';
        $col_headers[] = '&Delta;t, &deg;C';
        $col_headers[] = 'M1, т';
        $col_headers[] = 'M2, т';
        $col_headers[] = '&Delta;M, т';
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
        if (!$is_hourly) {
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

        if (!$is_hourly) {
            foreach ($readings_prev as $reading) {
                $arr = json_decode($reading->data_reading, true);
                if ($arr['Qо_Тв1_итог']) {
                    $m1_sum = $m1_sum + $arr['M1_Тв1_итог'];
                    $m2_sum = $m2_sum + $arr['M2_Тв1_итог'];
                    $qo_sum = $qo_sum + $arr['Qо_Тв1_итог'];
                    $qg_sum = $qg_sum + $arr['Qг_Тв1_итог'];
                    $vnr_sum = $vnr_sum + $arr['ВНР_Тв1_итог'];
                    $vos_sum = $vos_sum + $arr['ВОС_Тв1_итог'];
                    break;
                }
                $m1_sum = $m1_sum + $arr['M1_Тв1'];
                $m2_sum = $m2_sum + $arr['M2_Тв1'];
                $qo_sum = $qo_sum + $arr['Qо_Тв1'];
                $qg_sum = $qg_sum + $arr['Qг_Тв1'];
                $vnr_sum = $vnr_sum + $arr['ВНР_Тв1'];
                $vos_sum = $vos_sum + $arr['ВОС_Тв1'];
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
			$arr = json_decode($reading->data_reading, true);
			$reading_row = [];

            $date = $arr['ДатаВремя'];
			$vnr = $arr['ВНР_Тв1'];
			$t1 = $arr['t1_Тв1'];
			$t2 = $arr['t2_Тв1'];
			$dt = $arr['dt_Тв1'];
			$m1 = $arr['M1_Тв1'];
			$m2 = $arr['M2_Тв1'];
			$qo = $arr['Qо_Тв1'];
			$qg = $arr['Qг_Тв1'];
			$ns = $arr['НС_Тв1'];
			$vos = $arr['ВОС_Тв1'];

            $vnr_total = $vnr_total + $vnr;
            $t1_total = $t1_total + $t1;
            $t2_total = $t2_total + $t2;
            $dt_total = $dt_total + $dt;
            $m1_total = $m1_total + $m1;
            $m2_total = $m2_total + $m2;
            $dm_total = $dm_total + (($arr['M1_Тв1'] - $arr['M2_Тв1'])/1000);
            $qo_total = $qo_total + $qo;
            $qg_total = $qg_total + $qg;
            $num_records++;

            if (!$is_hourly) {
                $m1_sum = $m1_sum + $m1;
                $m2_sum = $m2_sum + $m2;
                $qo_sum = $qo_sum + $qo;
                $qg_sum = $qg_sum + $qg;
                $vnr_sum = $vnr_sum + $vnr;
                $vos_sum = $vos_sum + $vos;
            }

			$t = strtotime("$date");
            if ($is_hourly) {
                $date = date("d.m.Y H:i:s", $t);
            } else {
                $date = date("d.m.Y", $t);
            }
			$vnr = num_format($vnr, 2, ',', ' ');
			$t1 = num_format($t1 / 100, 2, ',', ' ');
			$t2 = num_format($t2 / 100, 2, ',', ' ');
			$dt = num_format($dt / 100, 2, ',', ' ');
			if ($code == 3) {
                $m1 = num_format($m1 / 1000, 3, ',', ' ');
                $m2 = num_format($m2 / 1000, 3, ',', ' ');
                $dm = num_format(($arr['M1_Тв1'] - $arr['M2_Тв1']) / 1000, 2, ',', ' ');
                $qo = num_format($qo / 10000, 2, ',', ' ');
                $qg = num_format($qg / 10000, 2, ',', ' ');
            } else {
                $m1 = num_format($m1 / 100, 3, ',', ' ');
                $m2 = num_format($m2 / 100, 3, ',', ' ');
                $dm = num_format(($arr['M1_Тв1'] - $arr['M2_Тв1']) / 100, 2, ',', ' ');
                $qo = num_format($qo / 1000, 2, ',', ' ');
                $qg = num_format($qg / 1000, 2, ',', ' ');
            }

            $fail = ($t1 > 90) || ($t2 > 90) || ($dt < 0) || ($vnr != 24) || (abs($dm) > ($m1 + $m2) * 0.04) ||
                ($t1 < 0) || ($t2 < 0);
            $fail2 = ($t1 > $t2) && ($m1 == 0) && ($m2 == 0);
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


        if (!$is_hourly) {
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
		return array($col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows);
	}

	/**
	 * @param Node $node
	 * @param $col_headers_sum
	 * @param $col_headers
	 * @param $date_from
	 * @param $date_to
	 * @param $reading_rows_sum
	 * @param $reading_rows
	 * @return array
	 */
	private function report_tsrv(Node $node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly)
	{
        if (!$is_hourly) {
            $col_headers_sum[] = 'Дата';
            $col_headers_sum[] = 'М1, т';
            $col_headers_sum[] = 'М2, т';
            $col_headers_sum[] = 'W, Гкал';
            $col_headers_sum[] = 'Время н.с., ч';
        }

		$col_headers[] = 'Дата';
		$col_headers[] = 'ВНР, ч';
		$col_headers[] = 't1, &deg;C';
		$col_headers[] = 't2, &deg;C';
		$col_headers[] = '&Delta;t, &deg;C';
		$col_headers[] = 'M1, т';
		$col_headers[] = 'M2, т';
		$col_headers[] = '&Delta;M, т';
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
        if (!$is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[0]->data_reading, true);
                $date = $arr['ДатаВремя'];
                $t = strtotime($date);
                $m1_sum = $arr['m1'];
                $m2_sum = $arr['m2'];
                $vns_sum = $arr['Tпр'];
                $w_sum = $arr['W6'];

                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($m1_sum / 1000, 3, ',', ' ');
                $reading_row_sum[] = num_format($m2_sum / 1000, 3, ',', ' ');
                $reading_row_sum[] = num_format($w_sum / 4186.80174034068, 3, ',', ' ');
                $reading_row_sum[] = num_format($vns_sum / 3600, 2, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }
		foreach ($readings as $reading) {
			$reading_row = [];
			$arr = json_decode($reading->data_reading, true);
			if (!$is_first) {
				$date = $arr['ДатаВремя'];
                $tnar = $arr['Tнар'];
                $tnar_prev = $arr_prev['Tнар'];
                $t1 = $arr['t1'];
				$t2 = $arr['t2'];
				$m1 = $arr['m1'];
				$m1_prev = $arr_prev['m1'];
				$m2 = $arr['m2'];
				$m2_prev = $arr_prev['m2'];
				$w = $arr['W6'];
				$w_prev = $arr_prev['W6'];

                $t = strtotime($date);
                if ($is_hourly) {
                    $date = date("d.m.Y H:i:s", $t);
                } else {
                    $date = date("d.m.Y", $t);
                }
                $vnr_total = $vnr_total + (($tnar - $tnar_prev) / 3600);
                $t1_total = $t1_total + ($t1 / 100);
                $t2_total = $t2_total + ($t2 / 100);
                $dt_total = $dt_total + (($t1 - $t2) / 100);
                $m1_total = $m1_total + (($m1 - $m1_prev) / 1000);
                $m2_total = $m2_total + (($m2 - $m2_prev) / 1000);
                $dm_total = $dm_total + ((($m1 - $m1_prev) - ($m2 - $m2_prev)) / 1000);
                $w_total = $w_total + (($w - $w_prev) / 4186.80174034068);
                $num_records++;

                $vnr = num_format((($tnar - $tnar_prev) / 3600), 2, ',', ' ');
				$dt = num_format(($t1 - $t2) / 100, 2, ',', ' ');
				$t1 = num_format($t1 / 100, 2, ',', ' ');
				$t2 = num_format($t2 / 100, 2, ',', ' ');
				$dm = num_format((($m1 - $m1_prev) - ($m2 - $m2_prev)) / 1000, 3, ',', ' ');
				$m1 = num_format(($m1 - $m1_prev) / 1000, 3, ',', ' ');
				$m2 = num_format(($m2 - $m2_prev) / 1000, 3, ',', ' ');
				$w = num_format(($w - $w_prev) / 4186.80174034068, 3, ',', ' ');

                $fail = ($t1 > 90) || ($t2 > 90) || ($dt < 0) || ($vnr != 24) || (abs($dm) > ($m1 + $m2) * 0.04) ||
                    ($t1 < 0) || ($t2 < 0);
                $fail2 = ($t1 > $t2) && ($m1 == 0) && ($m2 == 0);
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
			if (!$is_first) $reading_rows[] = $reading_row;
			$is_first = false;
			$arr_prev = $arr;
		}

		if ($num_records) {
            $reading_row =[];
            $reading_row[] = 'Среднее:';
            $reading_row[] = '';
            $reading_row[] = num_format($t1_total / $num_records , 2, ',', ' ');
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
            $reading_row[] = num_format($w_total , 3, ',', ' ');
            $reading_row[] = '';
            $reading_rows[] = $reading_row;
        }

        if (!$is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[count($readings) - 1]->data_reading, true);
                $date = $arr['ДатаВремя'];
                $t = strtotime($date);
                $m1_sum = $arr['m1'];
                $m2_sum = $arr['m2'];
                $vns_sum = $arr['Tпр'];
                $w_sum = $arr['W6'];

                $reading_row_sum = [];
                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($m1_sum / 1000, 3, ',', ' ');
                $reading_row_sum[] = num_format($m2_sum / 1000, 3, ',', ' ');
                $reading_row_sum[] = num_format($w_sum / 4186.80174034068, 3, ',', ' ');
                $reading_row_sum[] = num_format($vns_sum / 3600, 2, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }
		return array($col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows);
	}

	/**
	 * @param Node $node
	 * @param $col_headers_sum
	 * @param $col_headers
	 * @param $date_from
	 * @param $date_to
	 * @param $reading_rows_sum
	 * @param $reading_rows
	 * @return array
	 */
	private function report_tv7(Node $node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly)
	{
        if (!$is_hourly) {
            $col_headers_sum[] = 'Дата';
            $col_headers_sum[] = 'Qтв, Гкал';
            $col_headers_sum[] = 'Qг, Гкал';
            $col_headers_sum[] = 'ВОС, ч';
        }

		$col_headers[] = 'Дата';
		$col_headers[] = 'ВНР, ч';
		$col_headers[] = 'tx, &deg;C';
		$col_headers[] = 't1, &deg;C';
		$col_headers[] = 't2, &deg;C';
		$col_headers[] = '&Delta;t, &deg;C';
		$col_headers[] = 'M1, т';
		$col_headers[] = 'M2, т';
		$col_headers[] = '&Delta;M, т';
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
        if (!$is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[0]->data_reading, true);
                $date = $arr['ДатаВремя'];
                $t = strtotime($date);
                $qtv_sum = $arr['Qтв_ТВ1_итог'];
                $qg_sum = $arr['Qг_ТВ1_итог'];
                $vos_sum = $arr['ВОС_ТВ1_итог'];


                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($qtv_sum / 4.187605, 3, ',', ' ');
                $reading_row_sum[] = num_format($qg_sum / 4.187605, 3, ',', ' ');
                $reading_row_sum[] = num_format($vos_sum, 2, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }
		foreach ($readings as $reading) {
			$arr = json_decode($reading->data_reading, true);
			$reading_row = [];
			if (!$is_first) {
				$date = $arr['ДатаВремя'];
				$vnr = $arr['ВНР_ТВ1'];
				$th = $arr['tх_ТВ1'];
				$t1 = $arr['t1'];
				$t2 = $arr['t2'];
				$dt = $arr['dt_ТВ1'];
				$m1 = $arr['M1'];
				$m2 = $arr['M2'];
				$dm = $arr['dM_ТВ1'];
				$qtv = $arr['Qтв_ТВ1'];
				$qg = $arr['Qг_ТВ1'];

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
                    $date = date("d.m.Y H:i:s", $t);
                } else {
                    $date = date("d.m.Y", $t);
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

                $fail = ($t1 > 90) || ($t2 > 90) || ($dt < 0) || ($vnr != 24) || (abs($dm) > ($m1 + $m2) * 0.04) ||
                    ($t1 < 0) || ($t2 < 0);
                $fail2 = ($t1 > $t2) && ($m1 == 0) && ($m2 == 0);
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

        if (!$is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[count($readings) - 1]->data_reading, true);
                $date = $arr['ДатаВремя'];
                $t = strtotime($date);
                $qtv_sum = $arr['Qтв_ТВ1_итог'];
                $qg_sum = $arr['Qг_ТВ1_итог'];
                $vos_sum = $arr['ВОС_ТВ1_итог'];

                $reading_row_sum = [];
                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($qtv_sum / 4.187605, 3, ',', ' ');
                $reading_row_sum[] = num_format($qg_sum / 4.187605, 3, ',', ' ');
                $reading_row_sum[] = num_format($vos_sum, 2, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }
		return array($col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows);
	}





    /**
     * @param Node $node
     * @param $col_headers_sum
     * @param $col_headers
     * @param $date_from
     * @param $date_to
     * @param $reading_rows_sum
     * @param $reading_rows
     * @return array
     */
    private function report_tsrv24m(Node $node, $col_headers_sum, $col_headers, $date_from, $date_to, $reading_rows_sum, $reading_rows, $is_hourly)
    {
        if (!$is_hourly) {
            $col_headers_sum[] = 'Дата';
            $col_headers_sum[] = 'Wтс, Гкал';
            $col_headers_sum[] = 'Wгв, Гкал';
            $col_headers_sum[] = 'Mтс, т';
        }

        $col_headers[] = 'Дата';
        $col_headers[] = 'ВНР, ч';
        $col_headers[] = 'T1, &deg;C';
        $col_headers[] = 'T2, &deg;C';
        $col_headers[] = '&Delta;T, &deg;C';
        $col_headers[] = 'M1, т';
        $col_headers[] = 'M2, т';
        $col_headers[] = '&Delta;M, т';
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
        if (!$is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[0]->data_reading, true);
                $date = $arr['ДатаВремя'];
                $t = strtotime($date);
                $wo_sum = $arr['Wтс1'];
                $wg_sum = $arr['Wгв1'];
                $mo_sum = $arr['M11'] - $arr['M12'];

                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($wo_sum, 3, ',', ' ');
                $reading_row_sum[] = num_format($wg_sum, 3, ',', ' ');
                $reading_row_sum[] = num_format($mo_sum, 3, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }
        foreach ($readings as $reading) {
            $reading_row = [];
            $arr = json_decode($reading->data_reading, true);
            if (!$is_first) {
                $date = $arr['ДатаВремя'];
                $tnar = $arr['Tнар1'];
                $t1 = $arr['t11'];
                $t2 = $arr['t12'];
                $m1 = $arr['M11'];
                $m2 = $arr['M12'];
                $wo = $arr['Wтс1'];
                $wg = $arr['Wгв1'];

                $t = strtotime($date);
                if ($is_hourly) {
                    $date = date("d.m.Y H:i:s", $t);
                } else {
                    $date = date("d.m.Y", $t);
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

                //$fail = ($t1 > 90) || ($t2 > 90) || ($dt < 0) || ($vnr != 24) || (abs($dm) > ($m1 + $m2) * 0.04) ||
                //    ($t1 < 0) || ($t2 < 0);
                //$fail2 = ($t1 > $t2) && ($m1 == 0) && ($m2 == 0);
                //$fail = $fail || $fail2;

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
                //if ($reading->ignore_fail) {
                //    $reading_row[] = false;
                //} else {
                //    $reading_row[] = $fail;
                //}
            }
            if (!$is_first) $reading_rows[] = $reading_row;
            $is_first = false;
        }

        if ($num_records) {
            $reading_row =[];
            $reading_row[] = 'Среднее:';
            $reading_row[] = '';
            $reading_row[] = num_format($t1_total / $num_records , 2, ',', ' ');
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
            $reading_row[] = num_format($wo_total , 3, ',', ' ');
            $reading_row[] = num_format($wg_total , 3, ',', ' ');
            $reading_row[] = '';
            $reading_rows[] = $reading_row;
        }

        if (!$is_hourly) {
            if (count($readings)) {
                $arr = json_decode($readings[count($readings) - 1]->data_reading, true);
                $date = $arr['ДатаВремя'];
                $t = strtotime($date);
                $m1_sum = $arr['M11'];
                $m2_sum = $arr['M12'];
                $wo_sum = $arr['Wтс1'];
                $wg_sum = $arr['Wгв1'];

                $reading_row_sum = [];
                $reading_row_sum[] = date('d.m.Y', $t);
                $reading_row_sum[] = num_format($wo_sum, 3, ',', ' ');
                $reading_row_sum[] = num_format($wg_sum, 3, ',', ' ');
                $reading_row_sum[] = num_format($m1_sum-$m2_sum, 3, ',', ' ');
                $reading_rows_sum[] = $reading_row_sum;
            }
        }
        return array($col_headers_sum, $col_headers, $reading_rows_sum, $reading_rows);
    }

}
