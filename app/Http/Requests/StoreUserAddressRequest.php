<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'city'      => 'required|string|max:255',
            'street'    => 'required|string|max:255',
            'house'     => 'required|string|max:50',
            'entrance'  => 'nullable|string|max:50',
            'floor'     => 'nullable|string|max:50',
            'apartment' => 'nullable|string|max:50',
            'is_default'=> 'boolean',
            'exline_region_id'  => 'required|integer|min:1',
        ];
    }
}
