<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderReward extends Model
{
    protected $table = 'order_rewards';

    protected $fillable = [
        'order_id',
        'reward_id',
        'reward_option_id',
        'tokens_cost',
    ];

    public function option()
    {
        return $this->belongsTo(RewardOption::class, 'reward_option_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function reward()
    {
        return $this->belongsTo(Reward::class);
    }
}