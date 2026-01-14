<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'total', 'paid_money', 'bonus_used', 'cashback_earned',
        'pickup_point_id', 'user_address_id', 'delivery_type', 'waybill_id', 'waybill_name', 'pickup_order_id', 'delivery_price',
        'card_id', 'status', 'delivery_status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function products()
    {
        return $this->hasMany(OrderProduct::class);
    }

    public function rewards()
    {
        return $this->belongsToMany(
            Reward::class,
            'reward_claims',
            'order_id',
            'reward_id'
        )->withPivot('claimed_at');
    }

    public function pickupPoint()
    {
        return $this->belongsTo(PickupPoint::class);
    }

    public function address()
    {
        return $this->belongsTo(UserAddress::class, 'user_address_id');
    }

    public function card()
    {
        return $this->belongsTo(Card::class);
    }
}