<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreatePaymentRequest;
use App\Models\BonusTransaction;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\RewardClaim;
use App\Models\UserToken;
use App\Services\CdekService;
use App\Services\ExlineService;
use App\Services\PromoBonusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class RobokassaController extends Controller
{
    public function createPayment(CreatePaymentRequest $request)
    {
        $order = Order::findOrFail($request->order_id);
        if ((float)$request->paid_money !== (float)$order->paid_money) {
            return response()->json(['message' => 'Invalid paid_money value'], 422);
        }
        if ((float)$request->delivery_price !== (float)$order->delivery_price) {
            return response()->json(['message' => 'Invalid delivery_price value'], 422);
        }
        $user = $order->user;
        $amount = number_format(
            $request->paid_money + $request->delivery_price,
            2,
            '.',
            ''
        );
        if ($user->robokassa_op_key) {
            return $this->chargeByOpKey($order, $amount, $user->robokassa_op_key);
        }
        return $this->createPaymentUrl($order, $amount);
    }

    private function createPaymentUrl(Order $order, string $amount)
    {
        $login     = config('robokassa.login');
        $password1 = config('robokassa.password1');
        $baseUrl   = config('robokassa.base_url');
        $signature = md5("$login:$amount:{$order->id}:$password1");
        $query = http_build_query([
            'MerchantLogin'   => $login,
            'OutSum'          => $amount,
            'InvId'           => $order->id,
            'SignatureValue'  => $signature,
            // 'IsTest'          => 1,
            // 'Recurring'       => true,
            'Encoding'        => 'utf-8',
            'Culture'         => 'ru',
            'SuccessURL'      => config('robokassa.success_url'),
            'FailURL'         => config('robokassa.fail_url'),
        ]);
        return response()->json([
            'payment_url' => $baseUrl . '?' . $query
        ]);
    }

    private function chargeByOpKey(Order $order, string $amount, string $opKey)
    {
        $login     = config('robokassa.login');
        $password1 = config('robokassa.password1');
        $signature = md5("$login:$amount:{$order->id}:$password1");
        $params = [
            'MerchantLogin'  => $login,
            'OutSum'         => $amount,
            'InvId'          => $order->id,
            'SignatureValue' => $signature,
            // 'IsTest'         => 1,
            'PreviousInvoiceID' => $order->id, 
            'Recurring'      => true,
            'OpKey'          => $opKey,
        ];
        $response = Http::asForm()->post(
            'https://auth.robokassa.ru/Merchant/Recurring',
            $params
        );
        if ($response->failed()) {
            return response()->json([
                'message' => 'Recurring payment failed'
            ], 500);
        }
        return response()->json([
            'success' => true,
            'message' => 'Payment charged automatically'
        ]);
    }

    public function result(Request $request)
    {
        $outSum   = $request->OutSum;
        $invId    = $request->InvId;
        $sign     = strtoupper($request->SignatureValue);
        $password2 = config('robokassa.password2');
        $mySign = strtoupper(md5("$outSum:$invId:$password2"));
        if ($sign !== $mySign) {
            Log::error('Robokassa bad signature', $request->all());
            return response("bad sign", 400);
        }
        if (!is_numeric($invId)) {
            Log::info('TEST PAYMENT', [
                'invId'  => $invId,
                'amount' => $outSum,
                'opKey'  => $request->OpKey
            ]);
            return response("OK$invId", 200);
        }
        $order = Order::find($invId);
        $order->update([
            'status' => 'paid'
        ]);
        $user = $order->user;
        if (!empty($request->OpKey)) {
            $user->robokassa_op_key = $request->OpKey;
        }
        if ($order->bonus_used > 0) {
            $remaining = $order->bonus_used;
            if ($user->promo_bonus > 0) {
                $promoToUse = min($remaining, $user->promo_bonus);
                if ($promoToUse > 0) {
                    app(PromoBonusService::class)->consume($user, $promoToUse);
                    $remaining -= $promoToUse;
                    BonusTransaction::create([
                        'user_id' => $user->id,
                        'type'    => 'promo',
                        'amount'  => -$promoToUse,
                        'reason'  => 'Списание промо-бонусов за заказ',
                    ]);
                }
            }
            if ($remaining > 0 && $user->cash_bonus > 0) {
                $cashToUse = min($remaining, $user->cash_bonus);
                $user->cash_bonus -= $cashToUse;
                $remaining -= $cashToUse;
                BonusTransaction::create([
                    'user_id' => $user->id,
                    'type'    => 'cash',
                    'amount'  => -$cashToUse,
                    'reason'  => 'Списание кэш-бонусов за заказ',
                ]);
            }
        }
        foreach ($order->rewards as $reward) {
            $user->deductTokens($reward->pivot->tokens_cost);
            RewardClaim::firstOrCreate([
                'user_id' => $user->id,
                'reward_id' => $reward->id,
                'reward_option_id' => $reward->pivot->reward_option_id,
                'order_id' => $order->id,
            ], [
                'claimed_at' => now(),
            ]);
        }
        $cashbackPercent = $user->getCashbackPercent();
        $cashbackEarned = floor(
            $order->paid_money * $cashbackPercent / 100
        );
        if ($cashbackEarned > 0) {
            $user->cash_bonus += $cashbackEarned;
            $user->cash_bonus_expire_at = now()->addDays(180);
            $order->update([
                'cashback_earned' => $cashbackEarned
            ]);
            BonusTransaction::create([
                'user_id' => $user->id,
                'type'    => 'cash',
                'amount'  => $cashbackEarned,
                'reason'  => 'Кэшбэк за заказ',
                'expire_at' => $user->cash_bonus_expire_at,
            ]);
        }
        $user->total_spent += $order->paid_money;
        $moneyPerToken = (int) setting('tokens.money_per_token', 7000);
        $tokensEarned = floor($order->paid_money / $moneyPerToken);
        if ($tokensEarned > 0) {
            UserToken::generateForUser($user, $tokensEarned, $order->id);
        }
        $user->save();
        if ($order->delivery_type === 'courier') {
            $order->load(['products.product', 'address', 'rewards', 'user']);
            $cdekResponse = CdekService::createOrder($order);
            if ($cdekResponse && isset($cdekResponse['entity']['uuid'])) {
                $order->update([
                    'cdek_order_uuid' => $cdekResponse['entity']['uuid'],
                    'delivery_status' => 'Создан',
                ]);
            }
        }
        Log::info("Robokassa payment successful", [
            'order_id' => $invId,
            'amount'   => $outSum
        ]);
        return response("OK$invId", 200);
    }

    public function saveOpKey(Request $request)
    {
        $request->validate(['opKey' => 'nullable|string']);
        $user = auth()->user();
        if (!empty($request->opKey)) {
            $user->robokassa_op_key = $request->opKey;
            $user->save();
        }
        return response()->json(['success' => true]);
    }

    public function getOpKey()
    {
        $user = auth()->user();
        return response()->json(['opKey' => $user->robokassa_op_key]);
    }

    public function success(Request $request)
    {
        return response("
            <html>
                <head>
                    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                </head>
                <body style='
                    font-family: sans-serif;
                    margin: 0;
                    padding: 0;
                    background-color: #fafafa;
                    height: 100vh;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    text-align: center;
                '>
                    <div style='max-width: 400px; padding: 20px;'>
                        <h2 style='font-size: 28px; margin-bottom: 20px; color: #222;'>
                            Оплата успешно завершена!
                        </h2>
                        <p style='font-size: 20px; line-height: 1.6; color: #555;'>
                            Вы можете закрыть это окно и вернуться в приложение.
                        </p>
                    </div>
                </body>
            </html>
        ");
    }

    public function fail(Request $request)
    {
        return response()->json([
            'message' => 'Оплата отменена',
            'order_id' => $request->InvId
        ]);
    }
}
