<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoryBanner extends Model
{
    protected $fillable = [
        'image',
        'link_type',
        'link_value',
        'position'
    ];

    protected static function booted()
    {
        static::creating(function ($banner) {
            if ($banner->position === 0) {
                $banner->position = static::max('position') + 1;
            }
        });
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('position');
    }
}