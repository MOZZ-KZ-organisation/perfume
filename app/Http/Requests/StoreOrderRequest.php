<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'card_id' => ['required', 'integer', 'exists:cards,id'],
            'pickup_point_id' => ['required', 'integer', 'exists:pickup_points,id'],
            'use_bonus' => ['sometimes', 'boolean'],
        ];
    }
}
