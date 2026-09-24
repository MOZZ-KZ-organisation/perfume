<?php

namespace App\Http\Resources;

use App\Models\CdekZonePrice;
use App\Models\DeliveryMethod;
use App\Models\DeliveryPriceInterval;
use App\Models\PickupPoint;
use App\Models\Reward;
use App\Services\CdekService;
use App\Services\PromoBonusService;
use Illuminate\Http\Resources\Json\JsonResource;

class CheckoutResource extends JsonResource
{
    public function toArray($request)
    {
        $items = $this->cartItems()->with('product')->get();
        $total = $items->sum(
            fn($item) => $item->product->discounted_price * $item->quantity
        );
        $bonusAvailable = $this->cash_bonus + app(PromoBonusService::class)->available($this->resource);
        $maxBonusUsage = floor($total * 0.3);
        $bonusToUse = min($bonusAvailable, $maxBonusUsage);
        $finalTotal = max($total - $bonusToUse, 0);
        // $isTestOrder = (int)$finalTotal === 50;
        $cashbackPercent = $this->getCashbackPercent();
        $cashbackFuture = floor(($total - min($bonusAvailable, $maxBonusUsage)) * $cashbackPercent / 100);
        $availableRewards = Reward::where('tokens_cost', '<=', $this->active_tokens)
            ->with(['images', 'options'])->orderBy('position')->get();
        $deliveryMethods = DeliveryMethod::active()->get();
        $pickupEnabled = $deliveryMethods->contains('code', 'pickup');
        $courierEnabled = $deliveryMethods->contains('code', 'courier');
        $delivery = null;
        // if (!$isTestOrder && $courierEnabled && $request->has('user_address_id')) {
        if ($courierEnabled && $request->has('user_address_id')) {
            $address = $this->addresses()->find($request->user_address_id);    
            if ($address && $address->cdek_zone_id) {
                $interval = DeliveryPriceInterval::detectByOrderSum($finalTotal);
                $zonePrice = CdekZonePrice::where('cdek_zone_id', $address->cdek_zone_id)
                    ->where('delivery_price_interval_id', $interval->id)
                    ->value('delivery_price');
                $realPeriod = CdekService::getRealDeliveryPeriod($address);
                $delivery = [
                    'price'       => $zonePrice ?? 0,
                    'period_min'  => $realPeriod['period_min'],
                    'period_max'  => $realPeriod['period_max'],
                    'warning'     => $realPeriod['warning'],
                ];
            }
        }
        return [
            'items_count'     => $items->pluck('product_id')->unique()->count(),
            'total' => (int) $total,
            'bonus_available' => (int) $bonusAvailable,
            'max_bonus_usage' => (int) $maxBonusUsage,
            'bonus_to_use'    => (int) $bonusToUse,
            'final_total'     => (int) $finalTotal,
            'cashback_future' => (int) $cashbackFuture,
            'delivery_methods' => $deliveryMethods->map(fn($m) => [
                'code' => $m->code,
                'name' => $m->name,
            ]),
            // Самовывоз: оплата только на точке. Адреса доступны через GET /pickup-points
            'pickup_payment_on_spot' => $pickupEnabled,
            // 'delivery' => $isTestOrder ? [
            //     'price' => 0,
            //     'period_min' => null,
            //     'period_max' => null,
            // ] : ($courierEnabled ? $delivery : null),
            'delivery' => ($courierEnabled ? $delivery : null),
            'cards' => CardResource::collection($this->cards),
            'addresses' => UserAddressResource::collection($this->addresses),
            'active_tokens'   => (int) $this->active_tokens,
            'rewards' => RewardCheckoutResource::collection($availableRewards),
        ];
    }
}