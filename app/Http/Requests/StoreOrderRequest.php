<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules()
    {
        return [
            'delivery_type'  => ['required', 'in:pickup,courier'],

            // Самовывоз: pickup_point_id больше не нужен при оформлении
            // (точка не выбирается — клиент приходит на любой островок)
            'user_address_id' => [
                'required_if:delivery_type,courier',
                'nullable',
                'exists:user_addresses,id',
            ],

            'use_bonus' => ['boolean'],
            'rewards'   => ['nullable', 'array'],
            'rewards.*.id' => ['required', 'integer', 'exists:rewards,id'],
            'rewards.*.option_id' => ['nullable', 'integer', 'exists:reward_options,id'],
        ];
    }
}