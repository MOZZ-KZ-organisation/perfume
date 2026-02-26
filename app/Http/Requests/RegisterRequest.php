<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
            'email'       => 'required|string|email|unique:users,email',
            'phone'       => [
                'required',
                'string',
                'unique:users,phone',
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
