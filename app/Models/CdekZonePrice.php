<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CdekZonePrice extends Model
{
    protected $fillable = [
        'cdek_zone_id',
        'delivery_price_interval_id',
        'delivery_price',
    ];

    public function zone()
    {
        return $this->belongsTo(CdekZone::class);
    }

    public function interval()
    {
        return $this->belongsTo(DeliveryPriceInterval::class);
    }
}