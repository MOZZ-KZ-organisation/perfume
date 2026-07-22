<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAwaitingPickup = $this->status === 'awaiting_pickup';

        return [
            'id'              => $this->id,
            'total'           => (float) $this->total,
            'paid_money'      => (float) $this->paid_money + (float) $this->delivery_price,
            'bonus_used'      => (float) $this->bonus_used,
            'status'          => $this->status ?? 'pending',
            'delivery_type'   => $this->delivery_type,
            'created_at'      => $this->created_at?->toDateTimeString(),
            // Таймер обратного отсчёта для самовывоза
            'pickup_expires_at' => $isAwaitingPickup
                ? $this->pickup_expires_at?->toDateTimeString()
                : null,
            // Сколько секунд осталось (удобно для фронта)
            'pickup_expires_in_seconds' => $isAwaitingPickup && $this->pickup_expires_at
                ? max(0, now()->diffInSeconds($this->pickup_expires_at, false))
                : null,
        ];
    }
}