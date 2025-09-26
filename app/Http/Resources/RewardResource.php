<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RewardResource extends JsonResource
{
    public function toArray($request): array
    {
        $user = $request->user();
        $userTokens = $user?->active_tokens ?? 0;
        $tokensCost = (int) $this->tokens_cost;
        return [
            'id'          => $this->id,
            'tokens_cost' => $tokensCost,
            'progress'    => $userTokens . '/' . $tokensCost,
            'percent'     => $tokensCost > 0 
                                ? round(min(100, ($userTokens / $tokensCost) * 100)) 
                                : 0,
            'product'     => new ProductResource($this->whenLoaded('product')),
        ];
    }
}
