<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => 'required|string|max:255',
            'email'       => ['required','string','email', Rule::unique('users', 'email')->whereNull('deleted_at'),],
            'phone'       => [
                'required',
                'string',
                Rule::unique('users', 'phone')->whereNull('deleted_at'),
                'regex:/^(\+7|7|8)?7\d{9}$/',
            ],
            'password'    => 'required|string|min:8|confirmed',
            'birth_date'  => 'nullable|date',
            'gender'      => 'nullable|in:male,female,other',
            'avatar'      => 'nullable|image|mimes:jpg,jpeg,png|max:10240',
            'accepted_terms' => 'required|boolean|in:1',
        ];
    }
}
