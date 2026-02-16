<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'city'      => 'sometimes|required|string|max:255',
            'street'    => 'sometimes|required|string|max:255',
            'house'     => 'sometimes|required|string|max:50',
            'entrance'  => 'nullable|string|max:50',
            'floor'     => 'nullable|string|max:50',
            'apartment' => 'nullable|string|max:50',
            'is_default'=> 'boolean',
            'cdek_city_code'  => 'sometimes|required|integer|min:1',
        ];
    }
}
