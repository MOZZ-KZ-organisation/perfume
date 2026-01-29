<?php

namespace App\Services;

use App\Models\User;
use App\Models\BonusTransaction;
use Illuminate\Support\Facades\DB;

class PromoBonusService
{
    public function consume(User $user, float $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $remaining = $amount;
            $transactions = BonusTransaction::where('user_id', $user->id)
                ->where('type', 'promo')
                ->where('expired', false)
                ->where(function ($q) {
                    $q->whereNull('expire_at')
                      ->orWhere('expire_at', '>', now());
                })
                ->whereRaw('amount > used_amount')
                ->orderByRaw('expire_at IS NULL')
                ->orderBy('expire_at')->lockForUpdate()->get();
            foreach ($transactions as $tx) {
                if ($remaining <= 0) {
                    break;
                }
                $available = $tx->amount - $tx->used_amount;
                $toUse = min($available, $remaining);
                if ($toUse > 0) {
                    $tx->increment('used_amount', $toUse);
                    $remaining -= $toUse;
                }
            }
            if ($remaining > 0) {
                throw new \Exception('Недостаточно промо-бонусов');
            }
            $user->decrement('promo_bonus', $amount);
        });
    }
}