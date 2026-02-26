<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name'   => ['sometimes', 'string', 'max:255'],
            'phone'  => [
                'sometimes',
                'string',
                'regex:/^(\+7|7|8)?7\d{9}$/',
                "unique:users,phone,{$userId}",
            ],
            'email'  => ['sometimes', 'email', 'max:255', "unique:users,email,{$userId}"],
            'birth_date' => [
                'sometimes',
                'date',
                'before:today',
            ],
            'gender' => ['sometimes', 'in:male,female,unisex'],
            'avatar' => [
                'sometimes',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120'
            ],
        ];
    }
}
