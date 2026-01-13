<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Collection extends Model
{
    use HasFactory;
    protected $fillable = ['name', 'cover_image', 'position'];
    public function products()
    {
        return $this->belongsToMany(Product::class, 'collection_product');
    }
    protected static function booted()
    {
        static::creating(function ($collection) {
            if ($collection->position === 0) {
                $collection->position =
                    static::max('position') + 1;
            }
        });
    }
    public function scopeOrdered($query)
    {
        return $query->orderBy('position');
    }
}
