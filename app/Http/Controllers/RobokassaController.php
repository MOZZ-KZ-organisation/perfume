<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreatePaymentRequest;
use Illuminate\Http\Request;

class RobokassaController extends Controller
{
    public function createPayment(CreatePaymentRequest $request)
    {
        $login     = config('robokassa.login');
        $password1 = config('robokassa.password1');
        $test      = config('robokassa.test_mode');
        $baseUrl   = config('robokassa.base_url');
        $orderId = $request->order_id;
        $amount  = number_format($request->amount, 2, '.', '');
        $signature = md5("$login:$amount:$orderId:$password1");
        $query = http_build_query([
            'MerchantLogin'   => $login,
            'OutSum'          => $amount,
            'InvId'           => $orderId,
            'SignatureValue'  => $signature,
            'IsTest'          => $test,
            'Encoding'        => 'utf-8',
            'Culture'         => 'ru',
            'SuccessURL'      => config('robokassa.success_url'),
            'FailURL'         => config('robokassa.fail_url'),
        ]);
        $paymentUrl = $baseUrl . '?' . $query;
        return response()->json([
            'payment_url' => $paymentUrl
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
            \Log::error('Robokassa bad signature', $request->all());
            return response("bad sign", 400);
        }

        // TODO: обновить заказ
        // Order::where('id', $invId)->update(['status' => 'paid']);

        \Log::info("Robokassa payment successful", [
            'order_id' => $invId,
            'amount'   => $outSum
        ]);

        // Ответ ОБЯЗАТЕЛЬНО
        return response("OK$invId", 200);
    }

    public function success(Request $request)
    {
        return response()->json([
            'message' => 'Оплата прошла успешно!',
            'order_id' => $request->InvId
        ]);
    }

    public function fail(Request $request)
    {
        return response()->json([
            'message' => 'Оплата отменена',
            'order_id' => $request->InvId
        ]);
    }
}
