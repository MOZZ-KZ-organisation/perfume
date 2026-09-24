<?php

namespace App\Services;

use App\Models\User;
use App\Models\BonusTransaction;
use Illuminate\Support\Facades\DB;

class PromoBonusService
{
    /**
     * Реально доступные промо-бонусы клиента.
     * Считаем только по живым транзакциям (не сгоревшим и с остатком),
     * а не по счётчику users.promo_bonus, который обнуляется кроном с задержкой.
     */
    public function available(User $user): float
    {
        $live = (float) BonusTransaction::where('user_id', $user->id)
            ->where('type', 'promo')
            ->where('expired', false)
            ->where(function ($q) {
                $q->whereNull('expire_at')
                  ->orWhere('expire_at', '>', now());
            })
            ->whereRaw('amount > used_amount') // отсекает строки-списания с отрицательным amount
            ->sum(DB::raw('amount - used_amount'));

        return max(0.0, min($live, (float) $user->promo_bonus));
    }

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
            if (round($remaining, 2) > 0) {
                throw new \Exception('Недостаточно промо-бонусов');
            }
            $user->decrement('promo_bonus', $amount);
        });
    }

    /**
     * Возврат промо-бонусов при отмене заказа.
     * Восстанавливает used_amount у ещё не истёкших промо-транзакций
     * (уже истёкшие транзакции не трогаем — их бонусы сгорели безвозвратно).
     * Возвращает сумму, которую реально удалось вернуть в промо;
     * недостающую часть вызывающий код должен доначислить как кэш-бонус.
     */
    public function refund(User $user, float $amount, ?int $orderId = null): float
    {
        return DB::transaction(function () use ($user, $amount) {
            $remaining = $amount;

            $transactions = BonusTransaction::where('user_id', $user->id)
                ->where('type', 'promo')
                ->where('expired', false)
                ->where('used_amount', '>', 0)
                ->where(function ($q) {
                    $q->whereNull('expire_at')
                      ->orWhere('expire_at', '>', now());
                })
                ->orderByRaw('expire_at IS NULL')
                ->orderByDesc('expire_at')
                ->lockForUpdate()
                ->get();

            $refunded = 0.0;
            foreach ($transactions as $tx) {
                if ($remaining <= 0) {
                    break;
                }
                $toRefund = min($tx->used_amount, $remaining);
                if ($toRefund > 0) {
                    $tx->decrement('used_amount', $toRefund);
                    $remaining -= $toRefund;
                    $refunded += $toRefund;
                }
            }

            if ($refunded > 0) {
                $user->increment('promo_bonus', $refunded);
            }

            return $refunded;
        });
    }
}