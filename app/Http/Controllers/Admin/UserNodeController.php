<?php namespace App\Http\Controllers\Admin;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use Illuminate\Support\Facades\Input;
use App\User;
use App\Node;
use Illuminate\Http\Request;

class UserNodeController extends Controller {

	/**
	 * Display a listing of the resource.
	 *
	 * @return Response
	 */
	public function index()
	{
		//
	}

	/**
	 * Show the form for creating a new resource.
	 *
	 * @return Response
	 */
	public function create()
	{
		//
	}

	/**
	 * Store a newly created resource in storage.
	 *
	 * @return Response
	 */
	public function store(Node $node)
	{
		$input = array_except(Input::all(), '_method');
		$user = User::find($input['user_id']);

		$user->nodes()->save($node);

		return redirect()->back()
			->withSuccess("Узел $node->name успешно закреплен за пользователем $user->name");

	}

	/**
	 * Display the specified resource.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function show($id)
	{
		//
	}

	/**
	 * Show the form for editing the specified resource.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function edit($id)
	{
		//
	}

	/**
	 * Update the specified resource in storage.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function update($id)
	{
		//
	}

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function destroy(Node $node, User $user)
	{
		$user->nodes()->detach($node->mark_hash);
		return redirect()->back()
			->withSuccess("Узел $node->name успешно отсоединен от пользователя $user->name");
	}

}
