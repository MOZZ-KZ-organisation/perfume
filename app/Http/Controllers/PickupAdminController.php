<?php

namespace App\Http\Controllers;

use App\Models\BonusTransaction;
use App\Models\Order;
use App\Models\UserToken;
use App\Services\PromoBonusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Контроллер для страницы консультанта на точке самовывоза.
 * Доступен по /admin/offline — отдельная от Voyager страница.
 * Аутентификация: стандартная Voyager (admin.user middleware).
 */
class PickupAdminController extends Controller
{
    // ── Список активных заказов (ждут забора) ──────────────────────────────

    public function index(Request $request)
    {
        $tab = $request->get('tab', 'active'); // active | history

        if ($tab === 'history') {
            $orders = Order::whereIn('status', ['paid', 'cancelled', 'returned'])
                ->where('delivery_type', 'pickup')
                ->with(['user', 'products'])
                ->latest()
                ->paginate(30);
        } else {
            $orders = Order::where('status', 'awaiting_pickup')
                ->where('delivery_type', 'pickup')
                ->with(['user', 'products'])
                ->orderBy('pickup_expires_at')   // ближайшие к истечению — первыми
                ->get();
        }

        return view('admin.offline.index', compact('orders', 'tab'));
    }

    // ── Детали заказа ───────────────────────────────────────────────────────

    public function show(Order $order)
    {
        $order->load(['user', 'products']);
        return view('admin.offline.show', compact('order'));
    }

    // ── Оплата принята на кассе → списываем бонусы и начисляем кэшбэк ──────

    public function confirmPayment(Request $request, Order $order)
    {
        if ($order->status !== 'awaiting_pickup') {
            return back()->with('error', 'Заказ уже обработан.');
        }

        DB::transaction(function () use ($order) {
            $user = $order->user;

            // 1. Списание бонусов (прomo → cash)
            if ($order->bonus_used > 0) {
                $remaining = (float) $order->bonus_used;

                if ($user->promo_bonus > 0) {
                    $promoToUse = min($remaining, (float) $user->promo_bonus);
                    if ($promoToUse > 0) {
                        app(PromoBonusService::class)->consume($user, $promoToUse);
                        $remaining -= $promoToUse;
                        BonusTransaction::create([
                            'user_id' => $user->id,
                            'type'    => 'promo',
                            'amount'  => -$promoToUse,
                            'reason'  => "Списание промо-бонусов за заказ #{$order->id} (самовывоз)",
                        ]);
                    }
                }

                if ($remaining > 0 && $user->cash_bonus > 0) {
                    $cashToUse     = min($remaining, (float) $user->cash_bonus);
                    $user->cash_bonus -= $cashToUse;
                    BonusTransaction::create([
                        'user_id' => $user->id,
                        'type'    => 'cash',
                        'amount'  => -$cashToUse,
                        'reason'  => "Списание кэш-бонусов за заказ #{$order->id} (самовывоз)",
                    ]);
                }
            }

            // 2. Кэшбэк на реально оплаченную деньгами сумму
            $cashbackPercent = $user->getCashbackPercent();
            $paidWithMoney   = (float) $order->paid_money; // уже без бонусов
            $cashbackEarned  = (int) floor($paidWithMoney * $cashbackPercent / 100);

            if ($cashbackEarned > 0) {
                $user->cash_bonus           += $cashbackEarned;
                $user->cash_bonus_expire_at  = now()->addDays(180);
                BonusTransaction::create([
                    'user_id'   => $user->id,
                    'type'      => 'cash',
                    'amount'    => $cashbackEarned,
                    'reason'    => "Кэшбэк за заказ #{$order->id} (самовывоз)",
                    'expire_at' => $user->cash_bonus_expire_at,
                ]);
            }

            // 3. Токены (от полной суммы total)
            $moneyPerToken = (int) setting('tokens.money_per_token', 7000);
            $tokensEarned  = (int) floor((float) $order->total / $moneyPerToken);
            if ($tokensEarned > 0) {
                UserToken::generateForUser($user, $tokensEarned, $order->id);
            }

            // 4. total_spent
            $user->total_spent += $paidWithMoney;
            $user->save();

            // 5. Обновить заказ
            $order->update([
                'status'          => 'paid',
                'cashback_earned' => $cashbackEarned,
            ]);

            Log::info("Pickup order #{$order->id} confirmed by consultant", [
                'admin_id'       => Auth::id(),
                'bonus_used'     => $order->bonus_used,
                'cashback_earned'=> $cashbackEarned,
                'tokens_earned'  => $tokensEarned,
            ]);
        });

        return back()->with('success', "Заказ #{$order->id} оплачен. Бонусы списаны, кэшбэк начислен.");
    }

    // ── Возврат ─────────────────────────────────────────────────────────────

    public function refund(Request $request, Order $order)
    {
        if ($order->status !== 'paid') {
            return back()->with('error', 'Возврат возможен только для оплаченных заказов.');
        }

        DB::transaction(function () use ($order) {
            $user = $order->user;

            // 1. Отменить кэшбэк
            if ($order->cashback_earned > 0) {
                $toRemove        = min((float) $order->cashback_earned, (float) $user->cash_bonus);
                $user->cash_bonus -= $toRemove;
                BonusTransaction::create([
                    'user_id' => $user->id,
                    'type'    => 'cash',
                    'amount'  => -$toRemove,
                    'reason'  => "Отмена кэшбэка: возврат заказа #{$order->id}",
                ]);
            }

            // 2. Вернуть промо-бонусы (только если срок ещё не истёк)
            if ($order->bonus_used > 0) {
                // Проверяем, были ли промо-бонусы задействованы (через BonusTransaction)
                $promoSpent = BonusTransaction::where('user_id', $user->id)
                    ->where('type', 'promo')
                    ->where('reason', "like", "%заказ #{$order->id}%")
                    ->sum('amount'); // отрицательное число

                $promoToReturn = abs($promoSpent);

                if ($promoToReturn > 0) {
                    // Возвращаем промо только если ещё не истёк срок акции
                    // PromoBonusService::refund создаёт новую транзакцию
                    app(PromoBonusService::class)->refund($user, $promoToReturn, $order->id);
                }

                // Вернуть кэш-бонусы
                $cashSpent = BonusTransaction::where('user_id', $user->id)
                    ->where('type', 'cash')
                    ->where('reason', "like", "%заказ #{$order->id}%")
                    ->where('amount', '<', 0)
                    ->sum('amount');

                $cashToReturn = abs($cashSpent);
                if ($cashToReturn > 0) {
                    $user->cash_bonus += $cashToReturn;
                    BonusTransaction::create([
                        'user_id' => $user->id,
                        'type'    => 'cash',
                        'amount'  => $cashToReturn,
                        'reason'  => "Возврат кэш-бонусов: заказ #{$order->id}",
                    ]);
                }
            }

            $user->total_spent = max(0, $user->total_spent - (float) $order->paid_money);
            $user->save();

            $order->update(['status' => 'returned']);

            Log::info("Pickup order #{$order->id} refunded", ['admin_id' => Auth::id()]);
        });

        return back()->with('success', "Заказ #{$order->id} возвращён. Бонусы восстановлены.");
    }
}