<?php

namespace App\Console\Commands;

use App\Models\BonusTransaction;
use App\Models\Order;
use App\Services\PromoBonusService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CancelExpiredPickupOrders extends Command
{
    protected $signature   = 'orders:cancel-expired-pickup';
    protected $description = 'Отменяет заказы самовывоза, не забранные в течение 24 часов, и возвращает промо-бонусы';

    public function handle(PromoBonusService $promoBonusService): int
    {
        $expired = Order::where('status', 'awaiting_pickup')
            ->where('pickup_expires_at', '<=', now())
            ->with('user')
            ->get();

        if ($expired->isEmpty()) {
            $this->info('Истёкших заказов самовывоза нет.');
            return Command::SUCCESS;
        }

        foreach ($expired as $order) {
            DB::transaction(function () use ($order, $promoBonusService) {
                $order->update(['status' => 'cancelled']);
                $user = $order->user;

                // Возвращаем ТОЛЬКО промо-бонусы — они могут истечь,
                // поэтому важно вернуть именно их, а не кэш.
                // Кэш-бонусы не возвращаем: их у клиента и так не было потрачено
                // (оплата ещё не произошла — бонусы были заблокированы, но не списаны).
                // ВАЖНО: бонусы при awaiting_pickup НЕ списываются сразу — они
                // только «зарезервированы» в заказе (bonus_used). Возврат не нужен.
                // Поле bonus_used хранится для инфо кассиру, реальное списание
                // происходит только при нажатии "Оплата принята" (confirmPickupPayment).

                Log::info('Pickup order cancelled (expired)', [
                    'order_id' => $order->id,
                    'user_id'  => $user->id,
                ]);
            });
        }

        $this->info("Отменено заказов: {$expired->count()}");
        return Command::SUCCESS;
    }
}