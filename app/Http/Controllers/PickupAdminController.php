<?php

namespace App\Http\Controllers;

use App\Models\BonusTransaction;
use App\Models\Order;
use App\Models\UserToken;
use App\Services\PromoBonusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PickupAdminController extends Controller
{
    private function checkPinSession(Request $request)
    {
        return $request->session()->get('offline_auth') === true;
    }

    // ── PIN-страница ────────────────────────────────────────────────────────

    public function pinForm()
    {
        return view('admin.offline.pin');
    }

    public function pinSubmit(Request $request)
    {
        $pin = $request->input('pin');
        $correct = setting('offline.pin', '0000');

        if ($pin === (string) $correct) {
            $request->session()->put('offline_auth', true);
            $request->session()->put('offline_auth_at', now()->timestamp);
            return redirect('/admin/offline');
        }

        return back()->with('pin_error', 'Неверный PIN. Попробуйте ещё раз.');
    }

    public function pinLogout(Request $request)
    {
        $request->session()->forget(['offline_auth', 'offline_auth_at']);
        return redirect('/admin/offline/pin');
    }

    // ── Middleware-проверка сессии (вызывается в каждом методе) ─────────────

    private function requireAuth(Request $request)
    {
        // Сессия живёт 8 часов
        $authAt = $request->session()->get('offline_auth_at', 0);
        $expired = (now()->timestamp - $authAt) > (8 * 3600);

        if (!$this->checkPinSession($request) || $expired) {
            $request->session()->forget(['offline_auth', 'offline_auth_at']);
            return redirect('/admin/offline/pin');
        }
        return null;
    }

    // ── Список заказов ──────────────────────────────────────────────────────

    public function index(Request $request)
    {
        if ($redirect = $this->requireAuth($request)) return $redirect;

        $tab = $request->get('tab', 'active');

        if ($tab === 'history') {
            $orders = Order::whereIn('status', ['paid', 'cancelled', 'returned'])
                ->where('delivery_type', 'pickup')
                ->with(['user', 'products.product'])
                ->latest()
                ->paginate(30);
        } else {
            $orders = Order::where('status', 'awaiting_pickup')
                ->where('delivery_type', 'pickup')
                ->with(['user', 'products.product'])
                ->orderBy('pickup_expires_at')
                ->get();
        }

        return view('admin.offline.index', compact('orders', 'tab'));
    }

    // ── Детали заказа ───────────────────────────────────────────────────────

    public function show(Request $request, Order $order)
    {
        if ($redirect = $this->requireAuth($request)) return $redirect;

        $order->load(['user', 'products.product']);
        return view('admin.offline.show', compact('order'));
    }

    // ── Оплата принята ──────────────────────────────────────────────────────

    public function confirmPayment(Request $request, Order $order)
    {
        if ($redirect = $this->requireAuth($request)) return $redirect;

        if ($order->status !== 'awaiting_pickup') {
            return back()->with('error', 'Заказ уже обработан.');
        }

        DB::transaction(function () use ($order) {
            $user = $order->user;

            if ($order->bonus_used > 0) {
                $remaining = (float) $order->bonus_used;

                $promoAvailable = app(PromoBonusService::class)->available($user);
                if ($promoAvailable > 0) {
                    $promoToUse = min($remaining, $promoAvailable);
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
                    $cashToUse = min($remaining, (float) $user->cash_bonus);
                    $user->cash_bonus -= $cashToUse;
                    BonusTransaction::create([
                        'user_id' => $user->id,
                        'type'    => 'cash',
                        'amount'  => -$cashToUse,
                        'reason'  => "Списание кэш-бонусов за заказ #{$order->id} (самовывоз)",
                    ]);
                }
            }

            $cashbackPercent = $user->getCashbackPercent();
            $paidWithMoney   = (float) $order->paid_money;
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

            $moneyPerToken = (int) setting('tokens.money_per_token', 7000);
            $tokensEarned  = (int) floor((float) $order->total / $moneyPerToken);
            if ($tokensEarned > 0) {
                UserToken::generateForUser($user, $tokensEarned, $order->id);
            }

            $user->total_spent += $paidWithMoney;
            $user->save();

            $order->update([
                'status'          => 'paid',
                'cashback_earned' => $cashbackEarned,
            ]);

            Log::info("Pickup order #{$order->id} confirmed", [
                'bonus_used'      => $order->bonus_used,
                'cashback_earned' => $cashbackEarned,
                'tokens_earned'   => $tokensEarned,
            ]);
        });

        return back()->with('success', "Заказ #{$order->id} оплачен. Бонусы списаны, кэшбэк начислен.");
    }

    // ── Возврат ─────────────────────────────────────────────────────────────

    public function refund(Request $request, Order $order)
    {
        if ($redirect = $this->requireAuth($request)) return $redirect;

        if ($order->status !== 'paid') {
            return back()->with('error', 'Возврат возможен только для оплаченных заказов.');
        }

        DB::transaction(function () use ($order) {
            $user = $order->user;

            if ($order->cashback_earned > 0) {
                $toRemove = min((float) $order->cashback_earned, (float) $user->cash_bonus);
                $user->cash_bonus -= $toRemove;
                BonusTransaction::create([
                    'user_id' => $user->id,
                    'type'    => 'cash',
                    'amount'  => -$toRemove,
                    'reason'  => "Отмена кэшбэка: возврат заказа #{$order->id}",
                ]);
            }

            if ($order->bonus_used > 0) {
                $promoSpent = BonusTransaction::where('user_id', $user->id)
                    ->where('type', 'promo')
                    ->where('reason', 'like', "%заказ #{$order->id}%")
                    ->sum('amount');

                $promoToReturn = abs($promoSpent);
                if ($promoToReturn > 0) {
                    app(PromoBonusService::class)->refund($user, $promoToReturn, $order->id);
                }

                $cashSpent = BonusTransaction::where('user_id', $user->id)
                    ->where('type', 'cash')
                    ->where('reason', 'like', "%заказ #{$order->id}%")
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

            Log::info("Pickup order #{$order->id} refunded");
        });

        return back()->with('success', "Заказ #{$order->id} возвращён. Бонусы восстановлены.");
    }
}