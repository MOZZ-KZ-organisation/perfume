<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reward extends Model
{
    protected $fillable = [
        'title',
        'description',
        'tokens_cost',
        'position',
    ];

    public function images()
    {
        return $this->hasMany(RewardImage::class)->orderBy('position');
    }

    public function claims()
    {
        return $this->hasMany(RewardClaim::class);
    }

    protected static function booted()
    {
        static::creating(function ($reward) {
            if (!$reward->position) {
                $reward->position = Reward::max('position') + 1;
            }
        });
    }

    public function scopeOrdered($q)
    {
        $q->orderBy('position');
    }
}
