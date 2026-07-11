<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfflineSale extends Model
{
    protected $fillable = [
        'user_id',
        'point_id',
        'point_name',
        'amount',
        'bonus_used',
        'paid_amount',
        'cashback_earned',
        'tokens_earned',
        'loyalty_qr_token',
        'payment_method',
    ];

    protected $casts = [
        'amount'          => 'decimal:2',
        'bonus_used'      => 'decimal:2',
        'paid_amount'     => 'decimal:2',
        'cashback_earned' => 'decimal:2',
        'tokens_earned'   => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}