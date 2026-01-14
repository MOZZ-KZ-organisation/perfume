<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class RewardCheckoutResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'tokens_cost' => (int) $this->tokens_cost,
            'reward' => [
                'name' => $this->title,
                'image' => $this->images->first()
                    ? url(Storage::url($this->images->first()->path))
                    : null,
            ],
        ];
    }
}
