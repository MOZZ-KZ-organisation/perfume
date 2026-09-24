<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OfflineSaleService;
use App\Services\PromoBonusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LoyaltyController extends Controller
{
    public function __construct(
        private readonly OfflineSaleService $saleService
    ) {}

    // ═══════════════════════════════════════════════════════════════
    // КЛИЕНТСКИЕ ЭНДПОИНТЫ (auth:sanctum)
    // ═══════════════════════════════════════════════════════════════

    /**
     * Генерация QR-токена для клиента.
     * Клиент открывает раздел "Карта лояльности" — приложение запрашивает свежий токен.
     * TTL: 5 минут. При повторном вызове — перевыпускается.
     *
     * GET /loyalty/qr-token
     */
    public function generateQrToken(Request $request)
    {
        $user  = $request->user();
        $token = Str::random(48);           // криптографически случайный
        $expiresAt = now()->addMinutes(5);

        $user->update([
            'loyalty_qr_token'            => $token,
            'loyalty_qr_token_expires_at' => $expiresAt,
        ]);

        return response()->json([
            'token'      => $token,
            'expires_at' => $expiresAt->toIso8601String(),
            'expires_in' => 300, // секунд
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // ЭНДПОИНТЫ ДЛЯ PALOMA365 (paloma_api_key middleware)
    // ═══════════════════════════════════════════════════════════════

    /**
     * Шаг 2 по ТЗ: Paloma365 сканирует QR → запрашивает баланс клиента.
     *
     * GET /api/v1/loyalty/balance?token={token}
     *
     * Ответ: user_id, имя, баланс бонусов, максимальная скидка для данной суммы чека.
     * Параметр amount опционален — если передан, Paloma сразу знает сколько можно списать.
     */
    public function balance(Request $request)
    {
        $request->validate([
            'token'  => 'required|string',
            'amount' => 'sometimes|numeric|min:0',
        ]);

        $user = User::where('loyalty_qr_token', $request->token)
            ->whereNotNull('loyalty_qr_token_expires_at')
            ->where('loyalty_qr_token_expires_at', '>', now())
            ->first();

        if (!$user) {
            Log::warning('LoyaltyQR: invalid or expired token', [
                'token' => substr($request->token, 0, 8) . '...',
            ]);
            return response()->json([
                'code' => 401,
                'info' => 'QR-код недействителен или истёк. Попросите клиента обновить его.',
            ], 401);
        }

        $cashBonus  = $user->cashBonusExpired() ? 0 : (float) $user->cash_bonus;
        $promoBonus = app(PromoBonusService::class)->available($user);
        $total      = $cashBonus + $promoBonus;

        $response = [
            'user_id'           => $user->id,
            'name'              => $user->name,
            'phone'             => $user->phone,
            'loyalty_level'     => $user->getStatus(),
            'available_bonuses' => round($total, 2),
            'cash_bonus'        => round($cashBonus, 2),
            'promo_bonus'       => round($promoBonus, 2),
        ];

        // Если Paloma передала сумму чека — сразу считаем лимит списания
        if ($request->filled('amount')) {
            $calc = $this->saleService->calculateAvailableBonus($user, (float) $request->amount);
            $response['max_bonus_discount'] = $calc['max_bonus_discount'];
            $response['limit_percent']      = $calc['limit_percent'];
        }

        return response()->json($response);
    }

    /**
     * Шаг 4 по ТЗ: фиксация транзакции после успешной оплаты на кассе.
     * Paloma365 вызывает этот эндпоинт ТОЛЬКО когда оплата прошла.
     *
     * POST /api/v1/loyalty/confirm
     *
     * Body:
     *   token          string  — QR-токен клиента
     *   amount         number  — полная сумма чека (до скидки)
     *   apply_bonus    bool    — клиент согласился списать бонусы (Да/Нет)
     *   payment_method string  — kaspi | card | cash
     *   point_id       string? — ID точки в Paloma
     *   point_name     string? — название точки
     */
    public function confirm(Request $request)
    {
        $data = $request->validate([
            'token'          => 'required|string',
            'amount'         => 'required|numeric|min:1',
            'apply_bonus'    => 'required|boolean',
            'payment_method' => 'required|in:kaspi,card,cash',
            'point_id'       => 'nullable|string',
            'point_name'     => 'nullable|string',
        ]);

        $user = User::where('loyalty_qr_token', $data['token'])
            ->whereNotNull('loyalty_qr_token_expires_at')
            ->where('loyalty_qr_token_expires_at', '>', now())
            ->first();

        if (!$user) {
            Log::warning('LoyaltyQR confirm: invalid or expired token', [
                'token' => substr($data['token'], 0, 8) . '...',
            ]);
            return response()->json([
                'code' => 401,
                'info' => 'QR-код недействителен или истёк.',
            ], 401);
        }

        // Инвалидируем QR-токен сразу — каждый чек = новый QR
        $user->update([
            'loyalty_qr_token'            => null,
            'loyalty_qr_token_expires_at' => null,
        ]);

        $result = $this->saleService->process(
            user:          $user,
            amount:        (float) $data['amount'],
            applyBonus:    (bool)  $data['apply_bonus'],
            paymentMethod: $data['payment_method'],
            pointId:       $data['point_id']   ?? null,
            pointName:     $data['point_name'] ?? null,
            qrToken:       $data['token'],
        );

        return response()->json([
            'success' => true,
            'data'    => $result,
        ]);
    }
}