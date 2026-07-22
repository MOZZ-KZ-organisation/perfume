<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'total', 'paid_money', 'bonus_used', 'cashback_earned',
        'pickup_point_id', 'user_address_id', 'delivery_type', 'cdek_order_uuid', 'pickup_order_id', 'delivery_price',
        'card_id', 'status', 'delivery_status', 'cdek_number', 'pickup_expires_at',
    ];

    protected $casts = [
        'pickup_expires_at' => 'datetime',
    ];

    protected $appends = ['plain_address'];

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
            'order_rewards'
        )->withPivot('tokens_cost')->withTimestamps();
    }

    public function pickupPoint()
    {
        return $this->belongsTo(PickupPoint::class);
    }

    public function address()
    {
        return $this->belongsTo(UserAddress::class, 'user_address_id');
    }

    public function getPlainAddressAttribute(): ?string
    {
        return $this->address?->plain_address;
    }

    public function card()
    {
        return $this->belongsTo(Card::class);
    }

    public function getPaidTotalAttribute(): float
    {
        return (float) ($this->paid_money ?? 0)
             + (float) ($this->delivery_price ?? 0);
    }
}