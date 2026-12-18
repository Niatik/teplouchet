<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmployeeFormRequest;
use App\Models\Employee;
use App\Models\Node;
use Illuminate\Http\RedirectResponse;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = Employee::all();

        return view('admin.employee.index', compact('employees'));
    }

    public function create()
    {
        $employee = new Employee;

        return view('admin.employee.create', compact('employee'));
    }

    public function store(EmployeeFormRequest $request): RedirectResponse
    {
        $employee = Employee::create($request->validated());

        return redirect('/admin/employees/'.$employee->id)
            ->withSuccess("Запись о работнике $employee->name успешно создана.");
    }

    public function show(Employee $employee)
    {
        $nodes = Node::all();

        return view('admin.employee.show', compact('employee', 'nodes'));
    }

    public function edit(Employee $employee)
    {
        $nodes = Node::all();

        return view('admin.employee.edit', compact('employee', 'nodes'));
    }

    public function update(EmployeeFormRequest $request, Employee $employee): RedirectResponse
    {
        $employee->update($request->validated());

        return redirect('/admin/employees')
            ->withSuccess("Изменения данных работника $employee->name успешно сохранены.");
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return redirect('/admin/employees')
            ->withSuccess("Работник $employee->name была успешно удален.");
    }
}
