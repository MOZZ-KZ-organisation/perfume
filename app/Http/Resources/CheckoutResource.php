<?php

namespace App\Http\Resources;

use App\Models\PickupPoint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CheckoutResource extends JsonResource
{
    public function toArray($request)
    {
        $items = $this->cartItems()->with('product')->get();
        $total = $items->sum(fn($item) => $item->product->price * $item->quantity);
        // $count = $items->sum('quantity');
        $bonusAvailable = $this->cash_bonus + $this->promo_bonus;
        $maxBonusUsage = floor($total * 0.3);
        $bonusToUse = min($bonusAvailable, $maxBonusUsage);
        $finalTotal = max($total - $bonusToUse, 0);
        $cashbackPercent = $this->getCashbackPercent();
        $cashbackFuture = floor(($total - min($bonusAvailable, $maxBonusUsage)) * $cashbackPercent / 100);
        return [
            'items_count'     => $items->pluck('product_id')->unique()->count(),
            'total' => (int) $total,
            'bonus_available' => (int) $bonusAvailable,
            'max_bonus_usage' => (int) $maxBonusUsage,
            'bonus_to_use'    => (int) $bonusToUse,
            'final_total'     => (int) $finalTotal,
            'cashback_future' => (int) $cashbackFuture,
            'cards' => CardResource::collection($this->cards),
            'pickup_points' => PickupPointResource::collection(PickupPoint::all()),
        ];
    }
}
