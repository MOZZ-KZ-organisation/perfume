<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserToken extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'giveaway_id',
        'order_id',
        'token_code',
        'expires_at',
        'spent', 
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'spent' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function giveaway()
    {
        return $this->belongsTo(Giveaway::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public static function generateUniqueTokenCode(): string
    {
        do {
            $letter = strtoupper(chr(rand(65, 90)));
            $numbers = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $tokenCode = $letter . '-' . $numbers;
        } while (self::where('token_code', $tokenCode)->exists());
        return $tokenCode;
    }

    public static function generateForUser(User $user, int $amount = 1, ?int $orderId = null)
    {
        $tokens = [];
        $now = now();
        for ($i = 0; $i < $amount; $i++) {
            $tokens[] = [
                'user_id'    => $user->id,
                'order_id'   => $orderId,
                'token_code' => self::generateUniqueTokenCode(),
                'expires_at' => $now->copy()->addDays(180),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        self::insert($tokens);
    }
}
