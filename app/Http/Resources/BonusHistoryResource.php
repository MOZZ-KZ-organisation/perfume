<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BonusHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'amount' => (int) $this->amount,
            'reason' => $this->reason,
            'expired' => (bool) $this->expired,
            'created_at' => $this->created_at->format('d.m.Y'),
            'expire_at' => $this->expire_at
                ? $this->expire_at->format('d.m.Y') : null,
        ];
    }
}
