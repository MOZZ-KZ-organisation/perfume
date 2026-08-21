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
        if ($order->delivery_type === 'pickup') {
            return response()->json([
                'message' => 'Заказ самовывоза оплачивается на точке выдачи, онлайн-оплата недоступна.'
            ], 422);
        }
        if ((float)$request->paid_money !== (float)$order->paid_money) {
            return response()->json([
                'message' => 'Invalid paid_money value'
            ], 422);
        }
        if ((float)$request->delivery_price !== (float)$order->delivery_price) {
            return response()->json([
                'message' => 'Invalid delivery_price value'
            ], 422);
        }
        $user = $order->user;
        $amount = number_format(
            $order->paid_money + $order->delivery_price,
            2,
            '.',
            ''
        );
        if (!empty($user->robokassa_op_key)) {
            return $this->createSavedCardPayment(
                $order,
                $amount,
                $user->robokassa_op_key
            );
        }
        return $this->createFirstPayment(
            $order,
            $amount
        );
    }

    private function createFirstPayment(Order $order, string $amount)
    {
        $login = config('robokassa.login');
        $password1 = config('robokassa.password1');
        $resultUrl2 = urlencode(
            config('robokassa.result_url_2')
        );
        $signature = md5(
            "$login:$amount:{$order->id}:$resultUrl2:$password1"
        );
        $query = http_build_query([
            'MerchantLogin'  => $login,
            'OutSum'         => $amount,
            'InvId'          => $order->id,
            'SignatureValue' => $signature,
            'Culture'        => 'ru',
            'Encoding'       => 'utf-8',
            'SuccessURL'     => config('robokassa.success_url'),
            'FailURL'        => config('robokassa.fail_url'),
            'ResultUrl2'     => $resultUrl2,
        ]);
        $paymentUrl =
            'https://auth.robokassa.kz/Merchant/Index.aspx?' . $query;
        Log::info('Robokassa FIRST payment created', [
            'order_id' => $order->id,
            'amount' => $amount,
            'url' => $paymentUrl,
        ]);
        return response()->json([
            'payment_url' => $paymentUrl,
            'saved_card' => false,
        ]);
    }

    private function createSavedCardPayment(
        Order $order,
        string $amount,
        string $token
    ) {
        $login = config('robokassa.login');
        $password1 = config('robokassa.password1');
        $signature = md5(
            "$login:$amount:{$order->id}:$token:$password1"
        );
        $query = http_build_query([
            'MerchantLogin'  => $login,
            'OutSum'         => $amount,
            'InvId'          => $order->id,
            'Token'          => $token,
            'SignatureValue' => $signature,
            'Culture'        => 'ru',
            'Encoding'       => 'utf-8',
        ]);
        $paymentUrl =
            'https://auth.robokassa.kz/Merchant/Payment/CoFPayment?' . $query;
        Log::info('Robokassa SAVED CARD payment created', [
            'order_id' => $order->id,
            'amount' => $amount,
            'token' => $token,
            'url' => $paymentUrl,
        ]);
        return response()->json([
            'payment_url' => $paymentUrl,
            'saved_card' => true,
        ]);
    }

    public function result(Request $request)
    {
        Log::info('ROBOKASSA RESULT', $request->all());
        $outSum   = $request->OutSum;
        $invId    = $request->InvId;
        $sign     = strtoupper($request->SignatureValue);
        $password2 = config('robokassa.password2');
        $mySign = strtoupper(md5("$outSum:$invId:$password2"));
        if ($sign !== $mySign) {
            Log::error('Robokassa bad signature', $request->all());
            return response("bad sign", 400);
        }
        $order = Order::find($invId);
        // это test
        // if ((int)$order->paid_money === 50) {
        //     $order->update(['status' => 'paid']);
        //     $user = $order->user;
        //     if (!empty($request->OpKey)) {
        //         $user->robokassa_op_key = $request->OpKey;
        //         $user->save();
        //         Log::info('TEST OPKEY SAVED', [
        //             'user_id' => $user->id,
        //             'op_key' => $request->OpKey,
        //         ]);
        //     }
        //     Log::info('TEST PAYMENT SUCCESS', [
        //         'order_id' => $order->id
        //     ]);
        //     return response("OK$invId", 200);
        // }
        // till this
        $order->update([
            'status' => 'paid'
        ]);
        $user = $order->user;
        //this
        // if (!empty($request->OpKey)) {
        //     $user->robokassa_op_key = $request->OpKey;
        //     Log::info('OpKey saved from ResultURL', [
        //         'user_id' => $user->id,
        //         'op_key' => $request->OpKey,
        //     ]);
        // }
        //till this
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

    public function result2(Request $request)
    {
        $raw = $request->getContent();
        Log::info('ROBOKASSA RESULT2 RAW', [
            'body' => $raw
        ]);
        try {
            $parts = explode('.', $raw);
            if (count($parts) < 2) {
                Log::error('ROBOKASSA RESULT2 INVALID JWT');
                return response()->json([
                    'success' => false
                ], 400);
            }
            $payload = json_decode(
                base64_decode($parts[1]),
                true
            );
            Log::info('ROBOKASSA RESULT2 DECODED', [
                'payload' => $payload
            ]);
            $data = $payload['data'] ?? null;
            if (!$data) {
                return response()->json(['success' => false], 400);
            }
            $invId = $data['invId'] ?? null;
            $opKey = $data['opKey'] ?? null;
            if (!$invId || !$opKey) {
                return response()->json(['success' => false], 400);
            }
            $order = Order::find($invId);
            if (!$order) {
                return response()->json(['success' => true]);
            }
            $user = $order->user;
            $user->robokassa_op_key = $opKey;
            $user->save();
            Log::info('ROBOKASSA OPKEY SAVED', [
                'user_id' => $user->id,
                'op_key' => $opKey,
            ]);
            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            Log::error('ROBOKASSA RESULT2 ERROR', [
                'message' => $e->getMessage()
            ]);
            return response()->json(['success' => false], 500);
        }
    }

    public function deleteSavedCard(Request $request)
    {
        $request->user()->update(['robokassa_op_key' => null]);
        Log::info('Robokassa saved card deleted', [
            'user_id' => $request->user()->id,
        ]);
        return response()->json([
            'message' => 'Сохранённая карта удалена',
        ]);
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
