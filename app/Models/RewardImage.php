<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardImage extends Model
{
    protected $fillable = ['path', 'position'];

    public function reward()
    {
        return $this->belongsTo(Reward::class);
    }

    protected static function booted() {
        static::creating(function(RewardImage $image){
            if(!$image->position) {
                $image->position = RewardImage::where('reward_id', $image->reward_id)->max('position') + 1;
            }
        });
    }
}