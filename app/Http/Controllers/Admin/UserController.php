<?php namespace App\Http\Controllers\Admin;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use App\Node;
use App\Profile;
use Illuminate\Http\Request;
use App\Http\Requests\UserFormRequest;
use Illuminate\Support\Facades\Input;
use App\User;

class UserController extends Controller {

	/**
	 * Display a listing of the resource.
	 *
	 * @return Response
	 */
	public function index()
	{
		$users = User::all();
		return view('admin.user.index', compact('users'));
	}

	/**
	 * Show the form for creating a new resource.
	 *
	 * @return Response
	 */
	public function create()
	{
		$user = new User();
		return view('admin.user.create', compact('user'));
	}

	/**
	 * Store a newly created resource in storage.
	 *
	 * @return Response
	 */
	public function store(UserFormRequest $request)
	{
		$input = Input::all();
		$input['password'] = bcrypt($input['password']);
		$user = User::create($input);
		$profile = new Profile();
		$str_date = explode('.', $input['contract_date']);
		$profile->contract_date = date('Y-m-d', mktime(0, 0, 0, $str_date[1], $str_date[0], $str_date[2]));
		$user->profile()->save($profile);
		
		return redirect('/admin/users/'.$user->id)
			->withSuccess("Пользователь $user->name успешно создан.");
	}

	/**
	 * Display the specified resource.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function show(User $user)
	{
		$nodes = Node::all();
		return view('admin.user.show', compact('user', 'nodes'));
	}

	/**
	 * Show the form for editing the specified resource.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function edit(User $user)
	{
		$nodes = Node::all();
		return view('admin.user.edit', compact('user', 'nodes'));
	}

	/**
	 * Update the specified resource in storage.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function update(UserFormRequest $request, User $user)
	{
		$input = array_except(Input::all(), '_method');
		$str_date = explode('.', $input['contract_date']);
		$input['contract_date'] = date('Y-m-d', mktime(0, 0, 0, $str_date[1], $str_date[0], $str_date[2]));
		if ($input['password'] === 'password') {
			$input['password'] = $user->password;

		} else {
			$input['password'] = bcrypt($input['password']);
		}
		$user->update($input);
		if ($user->profile)
		{
			$profile = $user->profile;
			$profile->contract_date = $input['contract_date'];
			$profile->save();
		} else {
			$profile = new Profile();
			$profile->contract_date = $input['contract_date'];
			$user->profile()->save($profile);
		}

		return redirect("/admin/users")
			->withSuccess("Изменения пользователя $user->name успешно сохранены.");
	}

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function destroy(User $user)
	{
		$user->delete();

		return redirect('/admin/users')
			->withSuccess("Пользователь $user->name была успешно удален.");
	}
	
	public function getLog(User $user)
	{
		return view('admin.user.logs', compact('user'));
	}

}
