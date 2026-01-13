<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CollectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'position'    => $this->position,
            'name'        => $this->name,
            'cover_image' => $this->cover_image ? url('storage/' . $this->cover_image) : null,
        ];
    }
}
