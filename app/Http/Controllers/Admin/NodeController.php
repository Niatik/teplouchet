<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Node;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NodeController extends Controller
{
    public function index()
    {
        $nodes = Node::with('device')->with('employee')->with('modem')->get();
        foreach ($nodes as $node) {
            $fail = calc_fail_node($node);
            $node['fail_readings'] = $fail['fail'];
            $node['message_reading'] = $node['message_reading'].'. '.$fail['fail_message'];
        }
        $nodes = $nodes->sortByDesc(function ($node) {
            $res = 0;
            if ($node['fail'] > 0) {
                $res += 1;
            }
            if ($node['modem']) {
                $res += 2;
            }
            if ($node['fail_readings']) {
                $res += 4;
            }

            return $res;
        });

        return view('admin.node.index', compact('nodes'));
    }

    public function show(Node $node)
    {
        $users = User::all();

        return view('admin.node.show', compact('node', 'users'));
    }

    public function edit(Node $node)
    {
        $employees = Employee::all();
        $users = User::all();

        return view('admin.node.edit', compact('node', 'employees', 'users'));
    }

    public function update(Request $request, Node $node): RedirectResponse
    {
        $node->update($request->except(['_method', '_token']));

        return redirect('/admin/nodes')
            ->withSuccess("Изменения узла $node->name успешно сохранены.");
    }

    public function destroy(Node $node): RedirectResponse
    {
        $node->delete();

        return redirect('/admin/nodes')
            ->withSuccess("Узел $node->name был успешно удален.");
    }

    public function updateRange(Request $request, Node $node): RedirectResponse
    {
        $request->validate([
            'date_from' => 'required|date_format:d.m.Y',
            'date_to' => 'required|date_format:d.m.Y',
        ]);

        $date_from = Carbon::createFromFormat('!d.m.Y', $request->input('date_from'))->getTimestamp();
        $date_to = Carbon::createFromFormat('!d.m.Y', $request->input('date_to'))->getTimestamp();

        return redirect()->route('admin.nodes.dailyreadings', ['node' => $node->mark_hash, 'from' => $date_from, 'to' => $date_to]);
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

        return view('admin.node.readings', compact('reading_rows', 'node', 'col_headers', 'date_from', 'date_to', 'is_hourly'));
    }

    public function updateIgnore(Request $request): JsonResponse
    {
        $affected = DB::table('day_readings')
            ->where('mark_hash', $request->input('mark'))
            ->where('date_reading', $request->input('date'))
            ->update(['ignore_fail' => $request->input('ignore') === 'true' ? 1 : 0]);

        return response()->json(['error' => false, 'affected' => $affected, 'status_code' => 200]);
    }
}
