<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BonusTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'       => $this->id,
            'type'     => $this->type,
            'amount'   => $this->amount,
            'reason'   => $this->reason,
            'expire_at'=> $this->expire_at?->toDateTimeString(),
            'created_at'=> $this->created_at->toDateTimeString(),
        ];
    }
}
