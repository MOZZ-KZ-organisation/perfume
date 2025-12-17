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
        'exline_region_id',
        'exline_zone',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}