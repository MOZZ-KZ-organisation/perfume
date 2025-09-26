<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }

    public function rules(): array
    {
        return [
            'token'      => 'required|string',        
            'last_digits'=> 'nullable|string|size:4', 
            'brand'      => 'nullable|string|max:50',
            'holder'     => 'nullable|string|max:255',
            'expires_at' => 'nullable|date',
            'is_default' => 'sometimes|boolean',
        ];
    }
}
