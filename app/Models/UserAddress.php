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

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cdekZone()
    {
        return $this->belongsTo(CdekZone::class);
    }
}