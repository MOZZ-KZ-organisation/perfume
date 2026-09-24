<?php

namespace App\Http\Resources;

use App\Models\BonusTransaction;
use App\Services\PromoBonusService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BonusResource extends JsonResource
{
    public function toArray($request): array
    {
        $cashbackBonus = $this->cash_bonus ?? 0;
        $promoBonus    = app(PromoBonusService::class)->available($this->resource);
        $totalBonus    = $cashbackBonus + $promoBonus;
        $currentLevel  = $this->loyaltyLevel();
        $nextLevel     = $this->getNextLevel();
        $totalSpent    = $this->total_spent;
        $remainingToNext = $nextLevel
            ? max(0, $nextLevel->threshold - $this->total_spent)
            : null;
        $progressPercent = $nextLevel
            ? min(100, ($totalSpent / $nextLevel->threshold) * 100)
            : 100;
        $soonExpiringTx = BonusTransaction::select([
            'id', 'amount', 'used_amount', 'expire_at'])
            ->where('user_id', $this->id)->where('type', 'promo')
            ->where('expired', false)->whereNotNull('expire_at')
            ->where('expire_at', '>', now())
            ->where('expire_at', '<=', now()->addDays(7))
            ->whereColumn('used_amount', '<', 'amount')
            ->orderBy('expire_at')->limit(1)->first();
        $expiringPromo = null;
        if ($soonExpiringTx) {
            $expiringPromo = [
                'amount'     => (float) ($soonExpiringTx->amount - $soonExpiringTx->used_amount),
                'expire_at'  => $soonExpiringTx->expire_at->toDateString()
            ];
        }
        $expiringCash = null;
        if (
            $cashbackBonus > 0
            && $this->cash_bonus_expire_at !== null
            && $this->cash_bonus_expire_at->isFuture()
            && $this->cash_bonus_expire_at->diffInDays(now()) <= 7
        ) {
            $expiringCash = [
                'amount'    => (float) $cashbackBonus,
                'expire_at' => $this->cash_bonus_expire_at->toDateString(),
            ];
        }
        return [
            'total_bonus'             => (float) $totalBonus,
            'cashback_bonus'          => (float) $cashbackBonus,
            'promo_bonus'             => (float) $promoBonus,
            'promo_expiring_soon'     => $expiringPromo,
            'cash_expiring_soon'      => $expiringCash,
            'cashback_percent'        => (int) ($currentLevel?->cashback_percent ?? 0),
            'current_status'                  => $currentLevel?->name ?? 'Новичок',
            'next_cashback_percent'   => (int) ($nextLevel?->cashback_percent ?? 0),
            'remaining_to_next_level' => $remainingToNext,
            'next_status'                  => $nextLevel?->name,
            'upai_tokens'             => (int) $this->active_tokens,
            'progress_percent'        => round($progressPercent, 2)
        ];
    }
}