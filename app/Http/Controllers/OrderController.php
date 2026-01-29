<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\CheckoutResource;
use App\Http\Resources\OrderResource;
use App\Models\BonusTransaction;
use App\Models\DeliveryZonePrice;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reward;
use App\Models\UserToken;
use App\Services\ExlineService;
use App\Services\PromoBonusService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Auth::user()->orders()->with('products')->latest()->get();
        return OrderResource::collection($orders);
    }

    public function show(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Forbidden');
        }
        return new OrderResource($order->load(['products', 'address', 'pickupPoint']));
    }

    public function store(StoreOrderRequest $request)
    {
        $user = auth()->user();
        $cartItems = $user->cartItems()->with('product')->get();
        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }
        $total = $cartItems->sum(fn($item) => $item->product->price * $item->quantity);
        $bonusAvailable = $user->cash_bonus + $user->promo_bonus;
        $maxBonusUsage = floor($total * 0.3);
        $bonusUsed = 0;
        if ($request->boolean('use_bonus')) {
            $promoService = app(PromoBonusService::class);
            $bonusUsed = min($bonusAvailable, $maxBonusUsage);
            // списываем сначала promo_bonus, потом cash_bonus
            if ($bonusUsed > 0) {
                $remaining = $bonusUsed;
                if ($user->promo_bonus > 0) {
                    $promoToUse = min($remaining, $user->promo_bonus);
                    if ($promoToUse > 0) {
                        $promoService->consume($user, $promoToUse);
                        $remaining -= $promoToUse;
                    }
                }
                if ($remaining > 0 && $user->cash_bonus > 0) {
                    $cashToUse = min($remaining, $user->cash_bonus);
                    $user->cash_bonus -= $cashToUse;
                    $remaining -= $cashToUse;
                }
                // транзакция списания
                // BonusTransaction::create([
                //     'user_id' => $user->id,
                //     'type'    => 'debit',
                //     'amount'  => -$bonusUsed,
                //     'reason'  => 'Списание бонусов при заказе',
                // ]);
            }
        }
        $finalPrice = $total - $bonusUsed;
        // $cashbackPercent = $user->getCashbackPercent();
        // $cashbackEarned = floor($finalPrice * $cashbackPercent / 100);
        // $tokensEarned = floor($finalPrice / 5000);
        $deliveryPrice = 0;
        if ($request->delivery_type === 'courier') {
            $address = $user->addresses()->find($request->user_address_id);
            if (!$address) {
                return response()->json(['message' => 'Invalid address'], 422);
            }
            $zonePrice = DeliveryZonePrice::where('zone', $address->exline_zone)->first();
            $deliveryPrice = $zonePrice?->price ?? 0;
        }
        $order = Order::create([
            'user_id'        => $user->id,
            'total'          => $total,
            'paid_money'     => $finalPrice,
            'bonus_used'     => $bonusUsed,
            'cashback_earned'=> 0,
            'status'         => 'pending',
            'card_id'        => $request->card_id,
            'delivery_type'  => $request->delivery_type,
            'pickup_point_id'=> $request->delivery_type === 'pickup'
                ? $request->pickup_point_id
                : null,
            'user_address_id'=> $request->delivery_type === 'courier'
                ? $request->user_address_id
                : null,
            'delivery_price' => $deliveryPrice
        ]);
        foreach ($cartItems as $item) {
            $order->products()->create([
                'product_id' => $item->product_id,
                'quantity'   => $item->quantity,
                'price'      => $item->product->price,
            ]);
        }
        $rewardPayloads = $request->input('rewards', []);
        $rewardIds = collect($rewardPayloads)->pluck('id');
        $rewards = Reward::with('options')->whereIn('id', $rewardIds)->get();
        $totalTokensCost = $rewards->sum('tokens_cost');
        if ($totalTokensCost > $user->active_tokens) {
            return response()->json([
                'message' => 'Недостаточно жетонов'
            ], 422);
        }
        foreach ($rewardPayloads as $payload) {
            $reward = $rewards->firstWhere('id', $payload['id']);
            if (!$reward) {
                continue;
            }
            if ($reward->has_options) {
                if (empty($payload['option_id'])) {
                    return response()->json([
                        'message' => "Не выбрана опция для награды {$reward->title}"
                    ], 422);
                }
                if (!$reward->options->contains('id', $payload['option_id'])) {
                    return response()->json([
                        'message' => "Неверная опция награды {$reward->title}"
                    ], 422);
                }
            }
            $order->rewards()->attach($reward->id, [
                'tokens_cost' => $reward->tokens_cost,
                'reward_option_id' => $payload['option_id'] ?? null,
            ]);
        }
        // кэшбэк
        // if ($cashbackEarned > 0) {
        //     $user->cash_bonus += $cashbackEarned;
        //     // BonusTransaction::create([
        //     //     'user_id'   => $user->id,
        //     //     'type'      => 'credit',
        //     //     'amount'    => $cashbackEarned,
        //     //     'reason'    => 'Кэшбэк за заказ #' . $order->id,
        //     // ]);
        // }
        // if ($tokensEarned > 0) {
        //     UserToken::create([
        //         'user_id' => $user->id,
        //         'amount'  => $tokensEarned,
        //         'expires_at' => now()->addDays(180), // срок жизни 180 дней
        //     ]);
        // }
        $user->save();
        $user->cartItems()->delete();
        return new OrderResource(
            $order->load(['products', 'address', 'pickupPoint'])
        );
    }

    public function checkout()
    {
        return new CheckoutResource(auth()->user());
    }
}
