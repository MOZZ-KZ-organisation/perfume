<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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

    /** Срок жизни жетонов в днях с последнего начисления */
    public const LIFETIME_DAYS = 180;

    public static function generateForUser(User $user, int $amount = 1, ?int $orderId = null)
    {
        if ($amount <= 0) {
            return;
        }

        $tokens = [];
        $now = now();
        $expiresAt = $now->copy()->addDays(self::LIFETIME_DAYS);
        for ($i = 0; $i < $amount; $i++) {
            $tokens[] = [
                'user_id'    => $user->id,
                'order_id'   => $orderId,
                'token_code' => self::generateUniqueTokenCode(),
                'expires_at' => $expiresAt,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::transaction(function () use ($user, $tokens, $now, $expiresAt) {
            // Новое начисление продлевает все ещё действующие жетоны клиента.
            // Сгоревшие и потраченные не трогаем.
            self::where('user_id', $user->id)
                ->where('spent', false)
                ->where('expires_at', '>', $now)
                ->update(['expires_at' => $expiresAt]);

            self::insert($tokens);
        });
    }
}
