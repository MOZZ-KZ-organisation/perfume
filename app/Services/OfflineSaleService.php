<?php

namespace App\Services;

use App\Models\BonusTransaction;
use App\Models\OfflineSale;
use App\Models\User;
use App\Models\UserToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OfflineSaleService
{
    // По ТЗ: максимум 30% от суммы чека можно списать бонусами
    const BONUS_LIMIT_PERCENT = 30;

    public function __construct(
        private readonly PromoBonusService $promoBonusService
    ) {}

    /**
     * Рассчитать сколько бонусов можно списать.
     * Правило: min(баланс клиента, 30% от суммы чека).
     * По ТЗ: "всё или ничего" — возвращаем одно значение, кассир решает: применить или нет.
     */
    public function calculateAvailableBonus(User $user, float $amount): array
    {
        $limit     = floor($amount * self::BONUS_LIMIT_PERCENT / 100);
        $available = $this->promoBonusService->available($user) + ($user->cashBonusExpired() ? 0 : $user->cash_bonus);
        $canUse    = min($available, $limit);

        return [
            'available_bonuses'  => round($available, 2),
            'max_bonus_discount' => round($canUse, 2),   // это и есть "X бонусов" для диалога
            'limit_percent'      => self::BONUS_LIMIT_PERCENT,
            'amount'             => round($amount, 2),
        ];
    }

    /**
     * Провести офлайн-продажу после успешной оплаты на кассе.
     * Вызывается Paloma365 (или кассиром через отдельный эндпоинт) только после фактической оплаты.
     *
     * @param User   $user          Клиент
     * @param float  $amount        Полная сумма покупки (до скидки бонусами)
     * @param bool   $applyBonus    Применить ли бонусную скидку (ответ клиента "Да/Нет")
     * @param string $paymentMethod Способ оплаты: kaspi / card / cash
     * @param string|null $pointId  ID торговой точки Paloma
     * @param string|null $pointName Название точки
     * @param string|null $qrToken  QR-токен (для аудита)
     */
    public function process(
        User $user,
        float $amount,
        bool $applyBonus,
        string $paymentMethod = 'unknown',
        ?string $pointId = null,
        ?string $pointName = null,
        ?string $qrToken = null,
    ): array {
        return DB::transaction(function () use (
            $user, $amount, $applyBonus, $paymentMethod, $pointId, $pointName, $qrToken
        ) {
            $bonusUsed      = 0;
            $cashbackEarned = 0;
            $tokensEarned   = 0;

            // ── 1. СПИСАНИЕ БОНУСОВ ─────────────────────────────────────────
            if ($applyBonus) {
                ['max_bonus_discount' => $toDeduct] = $this->calculateAvailableBonus($user, $amount);

                if ($toDeduct > 0) {
                    $remaining = $toDeduct;

                    // Сначала промо-бонусы (они сгорают раньше)
                    $promoAvailable = $this->promoBonusService->available($user);
                    if ($promoAvailable > 0) {
                        $promoToUse = min($remaining, $promoAvailable);
                        if ($promoToUse > 0) {
                            $this->promoBonusService->consume($user, $promoToUse);
                            $remaining -= $promoToUse;
                            BonusTransaction::create([
                                'user_id' => $user->id,
                                'type'    => 'promo',
                                'amount'  => -$promoToUse,
                                'reason'  => 'Списание промо-бонусов (офлайн покупка)',
                            ]);
                        }
                    }

                    // Потом кэш-бонусы
                    if ($remaining > 0 && $user->cash_bonus > 0 && !$user->cashBonusExpired()) {
                        $cashToUse = min($remaining, $user->cash_bonus);
                        $user->cash_bonus -= $cashToUse;
                        $remaining        -= $cashToUse;
                        BonusTransaction::create([
                            'user_id' => $user->id,
                            'type'    => 'cash',
                            'amount'  => -$cashToUse,
                            'reason'  => 'Списание кэш-бонусов (офлайн покупка)',
                        ]);
                    }

                    $bonusUsed = $toDeduct - $remaining; // фактически списано
                }
            }

            $paidAmount = max(0, $amount - $bonusUsed);

            // ── 2. КЭШБЭК ───────────────────────────────────────────────────
            // Кэшбэк начисляется на сумму, которую клиент реально заплатил деньгами
            $cashbackPercent = $user->getCashbackPercent();
            $cashbackEarned  = (int) floor($paidAmount * $cashbackPercent / 100);

            if ($cashbackEarned > 0) {
                $user->cash_bonus            += $cashbackEarned;
                $user->cash_bonus_expire_at  = now()->addDays(180);
                BonusTransaction::create([
                    'user_id'   => $user->id,
                    'type'      => 'cash',
                    'amount'    => $cashbackEarned,
                    'reason'    => 'Кэшбэк за офлайн покупку',
                    'expire_at' => $user->cash_bonus_expire_at,
                ]);
            }

            // ── 3. TOTAL_SPENT + ЛОЯЛЬНОСТЬ ─────────────────────────────────
            // В total_spent идёт только реально заплаченная сумма (без бонусной скидки)
            $user->total_spent += $paidAmount;

            // ── 4. ТОКЕНЫ ───────────────────────────────────────────────────
            // Жетоны считаются от полной суммы покупки (amount), как и в онлайне
            $moneyPerToken = (int) setting('tokens.money_per_token', 7000);
            $tokensEarned  = (int) floor($amount / $moneyPerToken);

            if ($tokensEarned > 0) {
                // order_id = null для офлайн (нет заказа в системе)
                UserToken::generateForUser($user, $tokensEarned, null);
            }

            // ── 5. СОХРАНИТЬ ЮЗЕРА ──────────────────────────────────────────
            $user->save();

            // ── 6. ЗАПИСЬ ОФЛАЙН ПРОДАЖИ ────────────────────────────────────
            $sale = OfflineSale::create([
                'user_id'        => $user->id,
                'point_id'       => $pointId,
                'point_name'     => $pointName,
                'amount'         => $amount,
                'bonus_used'     => $bonusUsed,
                'paid_amount'    => $paidAmount,
                'cashback_earned'=> $cashbackEarned,
                'tokens_earned'  => $tokensEarned,
                'loyalty_qr_token' => $qrToken,
                'payment_method' => $paymentMethod,
            ]);

            Log::info('OfflineSale processed', [
                'user_id'        => $user->id,
                'sale_id'        => $sale->id,
                'amount'         => $amount,
                'bonus_used'     => $bonusUsed,
                'paid_amount'    => $paidAmount,
                'cashback_earned'=> $cashbackEarned,
                'tokens_earned'  => $tokensEarned,
                'point_id'       => $pointId,
            ]);

            return [
                'sale_id'         => $sale->id,
                'amount'          => $amount,
                'bonus_used'      => $bonusUsed,
                'paid_amount'     => $paidAmount,
                'cashback_earned' => $cashbackEarned,
                'tokens_earned'   => $tokensEarned,
                'new_balance'     => [
                    'cash_bonus'  => round($user->cash_bonus, 2),
                    'promo_bonus' => round($user->promo_bonus, 2),
                ],
                'loyalty_level'   => $user->getStatus(),
            ];
        });
    }
}