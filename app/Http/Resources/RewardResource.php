<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class RewardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $userTokens = $user?->active_tokens ?? 0;
        $cost = (int) $this->tokens_cost;
        $isAvailable = $userTokens >= $cost;
        return [
            'id'          => $this->id,
            'position'    => $this->position,
            'tokens_cost' => $cost,
            'progress'    => "{$userTokens}/{$cost}",
            'percent'     => $cost > 0
                ? round(min(100, ($userTokens / $cost) * 100))
                : 0,
            'is_available' => $isAvailable,
            'reward' => [
                'name'        => $this->title,
                'description' => $this->description,
                'images' => $this->images->map(
                    fn ($img) => url(Storage::url($img->path))
                )->values(),
                'has_options' => $this->has_options,
                'options'     => $this->when(
                    $this->has_options,
                    $this->options->map(fn ($option) => [
                        'id'   => $option->id,
                        'name' => $option->name,
                    ])->values(),
                    []
                ),
            ],
        ];
    }
}