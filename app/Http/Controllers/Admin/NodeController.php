<?php namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

use App\Node;
use App\Employee;
use App\User;

class NodeController extends Controller {

	/**
	 * Display a listing of the resource.
	 *
	 * @return Response
	 */
	public function index()
	{
		$nodes = Node::with('device')->with('employee')->with('modem')->get();
        foreach ($nodes as $node) {
            $fail = calc_fail_node($node);
            $node['fail_readings'] = $fail['fail'];
            $node['message_reading'] = $node['message_reading'].'. '.$fail['fail_message'];
        }

        $nodes = $nodes->sortByDesc(function ($node, $key) {
            $res = 0;
            if ($node['fail'] > 0) $res = $res + 1;
            if ($node['modem']) $res = $res + 2;
            if ($node['fail_readings']) $res = $res + 4;

            return $res;
        });

        return view('admin.node.index', compact('nodes'));
	}

	/**
	 * Display the specified resource.
	 *
	 * @param  Node  $node
	 * @return Response
	 */
	public function show(Node $node)
	{
		$users = User::all();
		return view('admin.node.show', compact('node', 'users'));
	}

	/**
	 * Show the form for editing the specified resource.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function edit(Node $node)
	{
		$employees = Employee::all();
		$users = User::all();
		return view('admin.node.edit', compact('node', 'employees', 'users'));
	}

	/**
	 * Update the specified resource in storage.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function update(Node $node)
	{
		$input = array_except(Input::all(), '_method');
		$node->update($input);

		return redirect("/admin/nodes")
			->withSuccess("Изменения узла $node->name успешно сохранены.");

	}

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function destroy(Node $node)
	{
		$node->delete();

		return redirect('/admin/nodes')
			->withSuccess("Узел $node->name был успешно удален.");
	}

    public function updateRange(Node $node)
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
        return Redirect::route('admin/nodes.dailyreadings', array('nodes' => $node->mark_hash, 'from' => $date_from, 'to' => $date_to));
    }

    public function getDailyReadings(Request $request, Node $node)
    {
        $is_hourly = false;
        $date_from = $request->get('from');
        $date_to = $request->get('to');
        list($date_from, $date_to, $col_headers, $reading_rows) = calcReadings($node, $date_from, $date_to, $is_hourly);
        return view("admin/node.readings", compact('reading_rows', 'node', 'col_headers', 'date_from', 'date_to', 'is_hourly'));
    }

    public function getHourlyReadings(Request $request, Node $node)
    {
        $is_hourly = true;
        $date_from = $request->get('from');
        $date_to = $request->get('to');

        list($date_from, $date_to, $col_headers, $reading_rows) = calcReadings($node, $date_from, $date_to, $is_hourly);

        return view("admin/node.readings", compact('reading_rows', 'node', 'col_headers', 'date_from', 'date_to', 'is_hourly'));
    }

    public function updateIgnore(Request $request)
    {
        $date = $request->get('date');
        $mark = $request->get('mark');
        $ignore = $request->get('ignore');
        $ignore_int = 0;
        if ($ignore == "true") {
            $ignore_int = 1;
        }
        $affected = DB::update('update day_readings set ignore_fail = ? where mark_hash = ? and date_reading = ?', [$ignore_int, $mark, $date]);
        return Response::json(array(
            'error' => false,
            'affected' => $affected,
            'status_code' => 200
        ));
    }
}
