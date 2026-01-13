<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'position',
        'name',
        'description',
        'price',
        'discount',
        'is_new',
        'gender',
    ];

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function getDiscountedPriceAttribute(): float
    {
        return round($this->price * (1 - $this->discount / 100), 2);
    }

    public function scopeOrderByPosition($query)
    {
        if (
            !request()->has('order_by') || 
            request('order_by') === 'position'
        ) {
            $query->orderBy('position', 'asc');
        }
    }

    protected static function booted()
    {
        static::creating(function (Product $product) {
            if (!$product->position || $product->position === 0) {
                $product->position = Product::max('position') + 1;
            }
        });
        static::saved(function (Product $product) {
            $request = request();
            if (!$request) {
                return;
            }
            if ($request->filled('deleted_images')) {
                $ids = json_decode($request->deleted_images, true);
                if (is_array($ids) && count($ids)) {
                    $images = $product->images()
                        ->whereIn('id', $ids)
                        ->get();
                    foreach ($images as $image) {
                        Storage::disk('public')->delete($image->path);
                        $image->delete();
                    }
                }
            }
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    $path = $file->store('products', 'public');
                    $product->images()->create([
                        'path' => $path,
                        'position' => $product->images()->max('position') + 1,
                    ]);
                }
            }
        });
        static::deleting(function (Product $product) {
            foreach ($product->images as $image) {
                Storage::disk('public')->delete($image->path);
            }
        });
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