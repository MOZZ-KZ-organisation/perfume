<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'position'         => $this->position,
            'name'             => $this->name,
            'description'      => $this->description,
            'price'            => (float) $this->price,
            'discount'         => $this->discount,
            'price_with_discount' => (float) $this->discounted_price,
            'images'           => $this->images->map(fn ($image) => [
                'id'  => $image->id,
                'position' => $image->position,
                'url' => url(Storage::url($image->path)),
            ])->values(),
            'is_new'           => (bool) $this->is_new,
            'gender'             => $this->gender,
            'is_available' => (bool) $this->is_available,
        ];
    }
}
