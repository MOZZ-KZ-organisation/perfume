<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'discount',
        'is_new',
    ];

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function getDiscountedPriceAttribute(): float
    {
        return round($this->price * (1 - $this->discount / 100), 2);
    }

    public function orders()
    {
        return $this->belongsToMany(Order::class, 'order_product')
            ->withPivot('quantity', 'price')
            ->withTimestamps();
    }

    public function segments()
    {
        return $this->belongsToMany(Segment::class, 'segment_product', 'product_id', 'segment_id');
    }
}