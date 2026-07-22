<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAwaitingPickup = $this->status === 'awaiting_pickup';

        return [
            'id'              => $this->id,
            'user_id'         => $this->user_id,
            'total'           => $this->total,
            'paid_money'      => $this->paid_money,
            'to_pay'          => $this->paid_money + $this->delivery_price,
            'bonus_used'      => $this->bonus_used,
            'cashback_earned' => $this->cashback_earned,
            'status'          => $this->status ?? 'pending',
            'delivery_status' => $this->delivery_status,
            'delivery_type'   => $this->delivery_type,
            'delivery_price'  => (float) $this->delivery_price,
            'cdek_number'     => $this->cdek_number,
            'pickup_order_id' => $this->pickup_order_id,
            'created_at'      => $this->created_at?->toDateTimeString(),
            // Таймер самовывоза
            'pickup_expires_at'         => $isAwaitingPickup
                ? $this->pickup_expires_at?->toDateTimeString()
                : null,
            'pickup_expires_in_seconds' => $isAwaitingPickup && $this->pickup_expires_at
                ? max(0, now()->diffInSeconds($this->pickup_expires_at, false))
                : null,
            'address' => $this->whenLoaded('address', fn() => new UserAddressResource($this->address)),
            'pickup_point' => $this->whenLoaded('pickupPoint', fn() => new PickupPointResource($this->pickupPoint)),
            'products' => $this->products->map(fn($op) => [
                'id'       => $op->product->id ?? null,
                'name'     => $op->product->name ?? null,
                'price'    => (float) $op->price,
                'quantity' => $op->quantity,
                'subtotal' => $op->price * $op->quantity,
            ]),
        ];
    }
}