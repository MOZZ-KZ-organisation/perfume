<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Segment extends Model
{
    protected $fillable = [
        'name',
        'days_without_purchase',
        'min_total_spent',
        'min_age',
        'gender',
        'product_ids',
    ];

    protected $casts = [
        'product_ids' => 'array',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function productIds()
    {
        return $this->belongsToMany(Product::class, 'products', 'id', 'id');
    }
}