<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'path', 'position'];

    public function product() {
        return $this->belongsTo(Product::class);
    }

    protected static function booted() {
        static::creating(function(ProductImage $image){
            if(!$image->position) {
                $image->position = ProductImage::where('product_id', $image->product_id)->max('position') + 1;
            }
        });
    }
}