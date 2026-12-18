<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|max:255',
            'email' => ['required', 'max:255', 'email', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'password' => 'required|max:60|confirmed',
            'contract_date' => 'required|date_format:d.m.Y',
            'is_admin' => 'nullable|in:0,1',
        ];
    }
}
