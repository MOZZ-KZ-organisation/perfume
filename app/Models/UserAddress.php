<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserAddress extends Model
{
    protected $fillable = [
        'city',
        'street',
        'house',
        'entrance',
        'floor',
        'apartment',
        'is_default',
        'cdek_city_code',
        'cdek_zone_id',
        'cdek_period_min',
        'cdek_period_max'
    ];

    protected $appends = ['full_address']; 

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cdekZone()
    {
        return $this->belongsTo(CdekZone::class);
    }

    public function getFullAddressAttribute(): string
    {
        $parts = [
            $this->street,
            $this->house ? 'д. ' . $this->house : null,
            $this->entrance ? 'подъезд ' . $this->entrance : null,
            $this->floor ? 'этаж ' . $this->floor : null,
            $this->apartment ? 'кв. ' . $this->apartment : null,
        ];
        return implode(', ', array_filter($parts));
    }

    public function getPlainAddressAttribute(): string
    {
        $parts = [
            $this->city,
            $this->street,
            $this->house,
            $this->entrance,
            $this->floor,
            $this->apartment,
        ];
        return implode(', ', array_filter($parts));
    }
}