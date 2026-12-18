<?php namespace App\Http\Requests;

use App\Http\Requests\Request;

class UserFormRequest extends Request {

	/**
	 * Determine if the user is authorized to make this request.
	 *
	 * @return bool
	 */
	public function authorize()
	{
		return true;
	}

	/**
	 * Get the validation rules that apply to the request.
	 *
	 * @return array
	 */
	public function rules()
	{

		return [
			'name' => 'required|max:255',
			'email' => 'required|max:255|email|unique:users,id',
			'password' => 'required|max:60|confirmed',
			'contract_date' => 'required:date',
		];
	}

}
