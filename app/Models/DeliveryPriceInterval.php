<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryPriceInterval extends Model
{
    protected $fillable = ['min_order_sum', 'max_order_sum'];

    public static function detectByOrderSum(float $sum): self
    {
        return self::where('min_order_sum', '<=', $sum)
            ->where(fn ($q) =>
                $q->where('max_order_sum', '>=', $sum)
                  ->orWhereNull('max_order_sum')
            )
            ->firstOrFail();
    }
}