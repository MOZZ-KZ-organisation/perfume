<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'user_id'         => $this->user_id,
            'total'           => $this->total,
            'paid_money'      => $this->paid_money,
            'to_pay'          => $this->paid_money + $this->delivery_price,
            'delivery_price'  => $this->delivery_price, 
            'bonus_used'      => $this->bonus_used,
            'cashback_earned' => $this->cashback_earned,
            'status'          => $this->status ?? 'pending',
            'delivery_status'   => $this->delivery_status,
            'created_at'      => $this->created_at?->toDateTimeString(),
            'delivery_type'    => $this->delivery_type,
            'delivery_price'   => (float) $this->delivery_price,
            'cdek_number'     => $this->cdek_number,
            'pickup_order_id'   => $this->pickup_order_id, 
            'address' => $this->whenLoaded('address', function () {
                return new UserAddressResource($this->address);
            }),
            'pickup_point' => $this->whenLoaded('pickupPoint', function () {
                return new PickupPointResource($this->pickupPoint);
            }),
            'products' => $this->products->map(function ($orderProduct) {
                return [
                    'id'       => $orderProduct->product->id ?? null,
                    'name'     => $orderProduct->product->name ?? null,
                    'price'    => (float) $orderProduct->price,
                    'quantity' => $orderProduct->quantity,
                    'subtotal' => $orderProduct->price * $orderProduct->quantity,
                ];
            }),
        ];
    }
}
