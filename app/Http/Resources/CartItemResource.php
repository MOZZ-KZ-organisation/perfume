<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray($request)
    {
        $product = $this->product;
        return [
            'id'       => $this->id,
            'quantity' => $this->quantity,
            'product'  => new ProductResource($this->whenLoaded('product')),
            'subtotal' => (float) ($product->discounted_price * $this->quantity),
        ];
    }
}
