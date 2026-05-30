<?php

namespace App\Console\Commands;

use App\Jobs\SendPushNotificationJob;
use App\Models\BonusTransaction;
use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class NotifyExpiringBonuses extends Command
{
    protected $signature = 'bonus:notify-expiring';
    protected $description = 'Отправляет push-уведомления о сгорании промо-бонусов за 7 и 1 день';
 
    private const MESSAGES = [
        'promo' => [
            7 => [
                'title' => 'Ваши бонусы ждут вас',
                'body'  => 'Через 7 дней срок действия ваших ПРОМО бонусов истечет. Самое время порадовать себя любимым ароматом или попробовать что-то новое.',
            ],
            1 => [
                'title' => 'Последний день ваших бонусов',
                'body'  => 'Завтра ваши накопленные ПРОМО бонусы будут аннулированы. Оформите заказ прямо сейчас, пока они еще активны!',
            ],
        ],
        'cash' => [
            7 => [
                'title' => 'Ваши бонусы ждут вас',
                'body'  => 'Через 7 дней срок действия ваших КЕШБЭК бонусов истечет. Самое время порадовать себя любимым ароматом или попробовать что-то новое.',
            ],
            1 => [
                'title' => 'Последний день ваших бонусов',
                'body'  => 'Завтра ваши накопленные КЕШБЭК бонусы будут аннулированы. Оформите заказ прямо сейчас, пока они еще активны!',
            ],
        ],
    ];

    public function handle(): int
    {
        foreach ([7, 1] as $days) {
            $this->notifyExpiringPromo($days);
            $this->notifyExpiringCash($days);
        }
        return Command::SUCCESS;
    }
 
    private function notifyExpiringPromo(int $days): void
    {
        $targetDate = Carbon::today()->addDays($days);
        $msg        = self::MESSAGES['promo'][$days];
        $transactions = BonusTransaction::query()
            ->where('type', 'promo')
            ->where('expired', false)
            ->whereNotNull('expire_at')
            ->whereDate('expire_at', $targetDate)
            ->whereRaw('amount > used_amount')->get();
        $grouped = $transactions
            ->groupBy('user_id')
            ->map(fn($txs) => $txs->sum(fn($tx) => $tx->amount - $tx->used_amount))
            ->filter(fn($remaining) => $remaining > 0);
        if ($grouped->isEmpty()) {
            $this->info("Promo ({$days}д): нет пользователей.");
            return;
        }
        foreach ($grouped as $userId => $remaining) {
            $user = User::find($userId);
            if (!$user || !$user->device_token) {
                continue;
            }
            $this->sendPush($user, $msg['title'], $msg['body']);
        }
        $this->info("Promo ({$days}д): уведомлено {$grouped->count()} пользователей.");
    }
 
    private function notifyExpiringCash(int $days): void
    {
        $targetDate = Carbon::today()->addDays($days);
        $msg        = self::MESSAGES['cash'][$days];
        $users = User::where('cash_bonus', '>', 0)
            ->whereNotNull('cash_bonus_expire_at')
            ->whereDate('cash_bonus_expire_at', $targetDate)->get();
        if ($users->isEmpty()) {
            $this->info("Cash ({$days}д): нет пользователей.");
            return;
        }
        foreach ($users as $user) {
            if (!$user->device_token) {
                continue;
            }
            $this->sendPush($user, $msg['title'], $msg['body']);
        }
        $this->info("Cash ({$days}д): уведомлено {$users->count()} пользователей.");
    }
 
    private function sendPush(User $user, string $title, string $body): void
    {
        $notification = PushNotification::create([
            'title'        => $title,
            'body'         => $body,
            'scheduled_at' => now(),
            'is_sent'      => true,
            'is_global'    => false,
        ]);
        $notification->users()->attach($user->id);
        dispatch(new SendPushNotificationJob($notification, [$user->id]));
    }
}