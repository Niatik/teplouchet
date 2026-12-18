<?php namespace App\Http\Controllers\Admin;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Input;
use App\Http\Requests\EmployeeFormRequest;
use App\Employee;
use App\Node;

class EmployeeController extends Controller {

	/**
	 * Display a listing of the resource.
	 *
	 * @return Response
	 */
	public function index()
	{
		$employees = Employee::all();
		return view('admin.employee.index', compact('employees'));
	}

	/**
	 * Show the form for creating a new resource.
	 *
	 * @return Response
	 */
	public function create()
	{
		$employee = new Employee();
		return view('admin.employee.create', compact('employee'));
	}

	/**
	 * Store a newly created resource in storage.
	 *
	 * @return Response
	 */
	public function store(EmployeeFormRequest $request)
	{
		$input = Input::all();
		$employee = Employee::create($input);

		return redirect('/admin/employees/'.$employee->id)
			->withSuccess("Запись о работнике $employee->name успешно создана.");
	}

	/**
	 * Display the specified resource.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function show(Employee $employee)
	{
		$nodes = Node::all();
		return view('admin.employee.show', compact('employee', 'nodes'));
	}

	/**
	 * Show the form for editing the specified resource.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function edit(Employee $employee)
	{
		$nodes = Node::all();
		return view('admin.employee.edit', compact('employee', 'nodes'));

	}

	/**
	 * Update the specified resource in storage.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function update(EmployeeFormRequest $request, Employee $employee)
	{
		$input = array_except(Input::all(), '_method');
		$employee->update($input);

		return redirect("/admin/employees")
			->withSuccess("Изменения данных работника $employee->name успешно сохранены.");
	}

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function destroy(Employee $employee)
	{
		$employee->delete();

		return redirect('/admin/employees')
			->withSuccess("Работник $employee->name была успешно удален.");

	}

}
