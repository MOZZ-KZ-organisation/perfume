<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'last_digits' => $this->last_digits,
            'brand' => $this->brand,
            'holder' => $this->holder,
            'expires_at' => $this->expires_at ? $this->expires_at->format('m/Y') : null,
            'is_default' => (bool) $this->is_default,
        ];
    }
}
