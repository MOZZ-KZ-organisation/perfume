<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => (int) $this->id,
            'name'        => $this->name,
            'email'       => $this->email,
            'phone'       => $this->phone,
            'birth_date'  => $this->birth_date?->toDateString(),
            'gender'      => $this->gender,
            'avatar_url'  => $this->avatar ? url(Storage::url($this->avatar)) : null,
        ];
    }
}
