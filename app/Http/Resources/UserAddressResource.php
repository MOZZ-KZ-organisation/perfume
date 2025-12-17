<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserAddressResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id'        => $this->id,
            'city'      => $this->city,
            'street'    => $this->street,
            'house'     => $this->house,
            'entrance'  => $this->entrance,
            'floor'     => $this->floor,
            'apartment' => $this->apartment,
            'is_default'=> (bool) $this->is_default,
            'exline_region_id' => $this->exline_region_id,
            'exline_zone'      => $this->exline_zone,
        ];
    }
}