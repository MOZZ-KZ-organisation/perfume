<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BonusTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'used_amount',
        'reason',
        'expire_at',
        'expired',
    ];

    protected $casts = [
        'expire_at' => 'datetime',
        'amount'    => 'decimal:2',
        'expired'   => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}