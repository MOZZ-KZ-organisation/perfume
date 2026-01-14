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
}