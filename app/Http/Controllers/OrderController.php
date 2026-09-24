<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\CheckoutResource;
use App\Http\Resources\OrderListResource;
use App\Http\Resources\OrderResource;
use App\Models\BonusTransaction;
use App\Models\CdekZonePrice;
use App\Models\DeliveryPriceInterval;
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
                if (isset($data['status_name']) && $order->delivery_status !== $data['status_name']) {
                    $update['delivery_status'] = $data['status_name'];
                }
                if (isset($data['cdek_number']) && !$order->cdek_number) {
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
        $user      = auth()->user();
        $cartItems = $user->cartItems()->with('product')->get();

        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 400);
        }

        $total          = $cartItems->sum(fn($item) => $item->product->discounted_price * $item->quantity);
        $bonusAvailable = $user->cash_bonus + app(PromoBonusService::class)->available($user);
        $maxBonusUsage  = floor($total * 0.3);
        $bonusUsed      = 0;

        if ($request->boolean('use_bonus')) {
            $bonusUsed = min($bonusAvailable, $maxBonusUsage);
        }

        $finalPrice   = $total - $bonusUsed;
        $deliveryPrice = 0;
        $isPickup      = $request->delivery_type === 'pickup';

        if (!$isPickup) {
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

        $order = DB::transaction(function () use (
            $user, $request, $total, $finalPrice, $bonusUsed,
            $deliveryPrice, $cartItems, $isPickup
        ) {
            $order = Order::create([
                'user_id'          => $user->id,
                'total'            => $total,
                'paid_money'       => $finalPrice,
                'bonus_used'       => $bonusUsed,
                'cashback_earned'  => 0,
                // Самовывоз: ждёт оплаты на точке. Курьер: pending (ждёт оплаты онлайн)
                'status'           => $isPickup ? 'awaiting_pickup' : 'pending',
                'delivery_type'    => $request->delivery_type,
                'pickup_point_id'  => null, // точка не выбирается
                'user_address_id'  => !$isPickup ? $request->user_address_id : null,
                'delivery_price'   => $deliveryPrice,
                // 24 часа на самовывоз
                'pickup_expires_at'=> $isPickup ? now()->addHours(24) : null,
            ]);

            foreach ($cartItems as $item) {
                $order->products()->create([
                    'product_id'       => $item->product_id,
                    'product_name'     => $item->product->name,
                    'quantity'         => $item->quantity,
                    'price'            => $item->product->discounted_price,
                    'original_price'   => $item->product->price,
                    'discount_percent' => $item->product->discount,
                ]);
            }

            // Награды за жетоны
            $rewardPayloads  = $request->input('rewards', []);
            $rewardIds       = collect($rewardPayloads)->pluck('id');
            $rewards         = Reward::with('options')->whereIn('id', $rewardIds)->get();
            $totalTokensCost = $rewards->sum('tokens_cost');

            if ($totalTokensCost > $user->active_tokens) {
                throw new \Exception('Недостаточно жетонов');
            }

            foreach ($rewardPayloads as $payload) {
                $reward = $rewards->firstWhere('id', $payload['id']);
                if (!$reward) continue;

                if ($reward->has_options) {
                    if (empty($payload['option_id'])) {
                        throw new \Exception("Не выбрана опция для награды {$reward->title}");
                    }
                    if (!$reward->options->contains('id', $payload['option_id'])) {
                        throw new \Exception("Неверная опция награды {$reward->title}");
                    }
                }

                $order->rewards()->attach($reward->id, [
                    'tokens_cost'      => $reward->tokens_cost,
                    'reward_option_id' => $payload['option_id'] ?? null,
                ]);
            }

            $user->save();
            $user->cartItems()->delete();

            return $order;
        });

        return new OrderResource($order->load(['products', 'address', 'pickupPoint']));
    }

    public function cancel(Order $order)
    {
        // Только свой заказ
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Forbidden');
        }
 
        // Отменить можно только awaiting_pickup
        if ($order->status !== 'awaiting_pickup') {
            return response()->json([
                'message' => 'Отмена невозможна. Заказ уже обработан или не является самовывозом.'
            ], 422);
        }
 
        DB::transaction(function () use ($order) {
            $user = $order->user;
 
            // Бонусы при awaiting_pickup ещё НЕ были реально списаны —
            // они лишь «зарезервированы» в поле bonus_used заказа.
            // Но если промо-бонус уже был consume() при создании — возвращаем.
            // Проверяем по BonusTransaction были ли реальные списания для этого заказа.
            $promoSpent = BonusTransaction::where('user_id', $user->id)
                ->where('type', 'promo')
                ->where('amount', '<', 0)
                ->where('reason', 'like', "%#{$order->id}%")
                ->sum('amount');
 
            $cashSpent = BonusTransaction::where('user_id', $user->id)
                ->where('type', 'cash')
                ->where('amount', '<', 0)
                ->where('reason', 'like', "%#{$order->id}%")
                ->sum('amount');
 
            // Возврат промо-бонусов (если были списаны)
            $promoToReturn = abs($promoSpent);
            if ($promoToReturn > 0) {
                app(PromoBonusService::class)->refund($user, $promoToReturn, $order->id);
            }
 
            // Возврат кэш-бонусов (если были списаны)
            $cashToReturn = abs($cashSpent);
            if ($cashToReturn > 0) {
                $user->cash_bonus += $cashToReturn;
                BonusTransaction::create([
                    'user_id' => $user->id,
                    'type'    => 'cash',
                    'amount'  => $cashToReturn,
                    'reason'  => "Возврат кэш-бонусов: отмена заказа #{$order->id}",
                ]);
            }
 
            $user->save();
            $order->update(['status' => 'cancelled']);
        });
 
        return response()->json([
            'message' => 'Заказ отменён.',
            'order'   => new OrderResource($order->fresh()->load(['products', 'address'])),
        ]);
    }

    public function checkout()
    {
        return new CheckoutResource(auth()->user());
    }
}