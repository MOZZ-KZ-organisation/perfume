<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends \TCG\Voyager\Models\User
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'phone', 'password',
        'birth_date', 'gender', 'avatar',
        'cash_bonus', 'promo_bonus',
        'cash_bonus_expire_at',
        'total_spent', 'device_token', 'last_login_at',
        'terms_accepted_at', 'robokassa_op_key',
        'loyalty_qr_token', 'loyalty_qr_token_expires_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at'      => 'datetime',
        'birth_date'             => 'date',
        'cash_bonus'             => 'decimal:2',
        'promo_bonus'            => 'decimal:2',
        'cash_bonus_expire_at'   => 'datetime',
        'last_login_at'          => 'datetime',
        'terms_accepted_at'      => 'datetime',
        'loyalty_qr_token_expires_at'    => 'datetime',
    ];

    public function cashBonusExpired(): bool
    {
        return $this->cash_bonus_expire_at !== null
            && $this->cash_bonus_expire_at->isPast();
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function cards()
    {
        return $this->hasMany(Card::class);
    }

    public function loyaltyLevel()
    {
        return LoyaltyLevel::where('threshold', '<=', $this->total_spent)
            ->orderByDesc('threshold')->first();
    }

    public function segments()
    {
        return $this->belongsToMany(Segment::class, 'segment_user', 'user_id', 'segment_id');
    }

    public function getStatus(): string
    {
        return $this->loyaltyLevel()?->name ?? 'Новичок';
    }

    public function getCashbackPercent(): int
    {
        return $this->loyaltyLevel()?->cashback_percent ?? 0;
    }

    public function getNextLevel(): ?LoyaltyLevel
    {
        return LoyaltyLevel::where('threshold', '>', $this->total_spent)
            ->orderBy('threshold')
            ->first();
    }

    public function bonusTransactions()
    {
        return $this->hasMany(BonusTransaction::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function addresses()
    {
        return $this->hasMany(UserAddress::class);
    }

    public function favorites() 
    {
        return $this->hasMany(Favorite::class);
    }

    public function gameTokens()
    {
        return $this->hasMany(UserToken::class);
    }

    public function getActiveTokensAttribute()
    {
        return $this->gameTokens()
            ->where('expires_at', '>', now())
            ->where('spent', false)->count();
    }

    public function tokensForGiveaway(int $giveawayId)
    {
        return $this->gameTokens()->where('giveaway_id', $giveawayId);
    }

    public function scopeFilterBySegment($query)
    {
        if (request()->has('segment_id')) {
            $query->whereHas('segments', fn($q) =>
                $q->where('segments.id', request('segment_id'))
            );
        }
        return $query;
    }

    public function deductTokens(int $amount): void
    {
        DB::transaction(function () use ($amount) {
            $remaining = $amount;
            $tokens = $this->gameTokens()
                ->where('expires_at', '>', now())
                ->where('spent', false)
                ->orderBy('created_at')
                ->lockForUpdate()->get();
            if ($tokens->count() < $amount) {
                throw new \Exception('Not enough tokens');
            }
            foreach ($tokens as $token) {
                $token->spent = true;
                $token->save();
                $remaining--;
                if ($remaining <= 0) {
                    break;
                }
            }
        });
    }

    protected static function booted()
    {
        static::deleting(function ($user) {
            $user->gameTokens()->delete();
        });
    }

    public function notifications()
    {
        return $this->belongsToMany(PushNotification::class, 'notification_user');
    }
}