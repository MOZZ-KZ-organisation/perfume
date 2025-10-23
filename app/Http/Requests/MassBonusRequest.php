<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MassBonusRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'user_ids'   => 'nullable|array',
            'segment_id' => 'nullable|exists:segments,id',
            'amount'     => 'required|numeric|min:0.01',
            'reason'     => 'required|string|max:255',
            'days_valid' => 'required|integer|min:1',
        ];
    }
}
