<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryZonePrice extends Model
{
    protected $fillable = [
        'zone',
        'price',
    ];
}