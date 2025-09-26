<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BonusTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',       // cash | promo
        'amount',
        'reason',     // регистрация, день рождения и т.д.
        'expire_at',
    ];

    protected $casts = [
        'expire_at' => 'datetime',
        'amount'    => 'decimal:2',
    ];

    // 🔗 Связь: каждая транзакция принадлежит пользователю
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Проверка, просрочен ли бонус
    public function isExpired(): bool
    {
        return $this->expire_at && $this->expire_at->isPast();
    }
}