<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardClaim extends Model
{
    protected $fillable = [
        'user_id',
        'reward_id',
        'reward_option_id',
        'order_id',
        'claimed_at',
    ];

    protected $casts = [
        'claimed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reward()
    {
        return $this->belongsTo(Reward::class);
    }

    public function option()
    {
        return $this->belongsTo(RewardOption::class, 'reward_option_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}