<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;

class Segment extends Model
{
    protected $fillable = [
        'name',
        'days_without_purchase',
        'days_without_login',
        'min_total_spent',
        'min_bonus_balance',
        'min_tokens',
        'min_age',
        'max_age',
        'gender',
        'city',
        'status',
        'product_ids',
        'min_orders_count',
    ];

    protected $casts = [
        'product_ids' => 'array',
        'min_bonus_balance' => 'decimal:2',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'segment_product', 'segment_id', 'product_id');
    }

    protected static function booted()
    {
        static::created(function ($segment) {
            Artisan::call('segments:update');
        });
    }
}