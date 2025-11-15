<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BonusResource extends JsonResource
{
    public function toArray($request): array
    {
        $cashbackBonus = $this->cash_bonus ?? 0;
        $promoBonus    = $this->promo_bonus ?? 0;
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
        return [
            'total_bonus'             => (float) $totalBonus,
            'cashback_bonus'          => (float) $cashbackBonus,
            'promo_bonus'             => (float) $promoBonus,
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