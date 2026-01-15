<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'reward_id',
        'name',
    ];

    public function reward()
    {
        return $this->belongsTo(Reward::class);
    }
}
