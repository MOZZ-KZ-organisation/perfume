<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreatePaymentRequest extends FormRequest
{
    public function authorize()
    {
        return true; 
    }

    public function rules()
    {
        return [
            'order_id' => 'required|integer',
            'paid_money'   => 'required|numeric|min:1',
            'delivery_price' => 'required|numeric|min:0'
        ];
    }
}
