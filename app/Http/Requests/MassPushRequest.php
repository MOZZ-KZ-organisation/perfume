<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MassPushRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_ids'     => 'nullable|array',
            'segment_id'   => 'nullable|exists:segments,id',
            'title'        => ['required', 'string', 'max:255'],
            'body'         => ['required', 'string'],
        ];
    }
}
