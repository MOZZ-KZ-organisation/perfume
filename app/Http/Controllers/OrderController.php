<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\CheckoutResource;
use App\Http\Resources\OrderListResource;
use App\Http\Resources\OrderResource;
use App\Models\BonusTransaction;
use App\Models\CdekZonePrice;
use App\Models\DeliveryPriceInterval;
use App\Models\DeliveryZonePrice;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reward;
use App\Models\UserToken;
use App\Services\CdekService;
use App\Services\ExlineService;
use App\Services\PromoBonusService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Auth::user()->orders()->with('products')->latest()->get();
        return OrderListResource::collection($orders);
    }

    public function show(Order $order)
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Forbidden');
        }
        if (
            $order->delivery_type === 'courier'
            && $order->cdek_order_uuid
        ) {
            $data = CdekService::getOrderStatus($order->cdek_order_uuid);
            if ($data) {
                $update = [];
                if (
                    isset($data['status_name'])
                    && $order->delivery_status !== $data['status_name']
                ) {
                    $update['delivery_status'] = $data['status_name'];
                }
                if (
                    isset($data['cdek_number'])
                    && !$order->cdek_number
                ) {
                    $update['cdek_number'] = $data['cdek_number'];
                }
                if (!empty($update)) {
                    $order->update($update);
                }
            }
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
        $total = $cartItems->sum(
            fn($item) => $item->product->discounted_price * $item->quantity
        );
        $bonusAvailable = $user->cash_bonus + $user->promo_bonus;
        $maxBonusUsage = floor($total * 0.3);
        $bonusUsed = 0;
        if ($request->boolean('use_bonus')) {
            $bonusUsed = min($bonusAvailable, $maxBonusUsage);
        }
        $finalPrice = $total - $bonusUsed;
        // $isTestOrder = (int)$finalPrice === 50;
        $deliveryPrice = 0;
        // if (
        //     !$isTestOrder &&
        //     $request->delivery_type === 'courier'
        // ) {
        if ($request->delivery_type === 'courier') {
            $address = $user->addresses()->find($request->user_address_id);
            if (!$address || !$address->cdek_zone_id) {
                return response()->json(['message' => 'Invalid address'], 422);
            }
            $interval = DeliveryPriceInterval::detectByOrderSum($finalPrice);
            if ($interval) {
                $deliveryPrice = CdekZonePrice::where('cdek_zone_id', $address->cdek_zone_id)
                    ->where('delivery_price_interval_id', $interval->id)
                    ->value('delivery_price') ?? 0;
            }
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
                'product_id'        => $item->product_id,
                'product_name'      => $item->product->name,
                'quantity'          => $item->quantity,
                'price'             => $item->product->discounted_price,
                'original_price'    => $item->product->price,
                'discount_percent'  => $item->product->discount,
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
