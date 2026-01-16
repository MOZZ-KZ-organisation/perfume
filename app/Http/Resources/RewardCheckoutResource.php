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
            'has_options' => (bool) $this->has_options,
            'options' => $this->has_options
                ? $this->options->map(fn ($o) => [
                    'id' => $o->id,
                    'name' => $o->name,
                ])
                : [],
            'reward' => [
                'name' => $this->title,
                'image' => $this->images->first()
                    ? url(Storage::url($this->images->first()->path))
                    : null,
            ],
        ];
    }
}