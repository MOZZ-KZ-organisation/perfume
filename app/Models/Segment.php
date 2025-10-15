<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;

class Segment extends Model
{
    protected $fillable = [
        'name',
        'days_without_purchase',
        'min_total_spent',
        'min_age',
        'gender',
    ];

    protected $casts = [
        'product_ids' => 'array',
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