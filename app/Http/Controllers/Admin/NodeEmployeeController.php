<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Node;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NodeEmployeeController extends Controller
{
    public function store(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate(['mark_hash' => 'required|exists:nodes,mark_hash']);

        $node = Node::findOrFail($data['mark_hash']);
        $employee->nodes()->save($node);

        return redirect()->back()
            ->withSuccess("Узел $node->name успешно закреплен за работником $employee->name");
    }

    public function destroy(Employee $employee, Node $node): RedirectResponse
    {
        $node->employee()->dissociate();
        $node->save();

        return redirect()->back()
            ->withSuccess("Узел $node->name успешно отсоединен от работника $employee->name");
    }
}
