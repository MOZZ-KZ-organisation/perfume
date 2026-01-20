<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class GiveawayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'photo' => url(Storage::url($this->photo)),
            'start_at' => $this->start_at->format('d.m.Y'),
            'end_at' => $this->end_at->format('d.m.Y'),
        ];
    }
}
