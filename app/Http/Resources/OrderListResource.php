<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'total'          => (float) $this->total + (float) $this->delivery_price,
            'paid_money'     => (float) $this->paid_money,
            'status'         => $this->status ?? 'pending',
            'delivery_type'  => $this->delivery_type,
            'created_at'     => $this->created_at?->toDateTimeString(),
        ];
    }
}