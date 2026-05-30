<?php

namespace App\Console\Commands;

use App\Jobs\SendPushNotificationJob;
use App\Models\PushNotification;
use App\Models\UserToken;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
 
class NotifyExpiringTokens extends Command
{
    protected $signature = 'tokens:notify-expiring';
    protected $description = 'Отправляет push-уведомления о сгорании жетонов за 7 и 1 день';
    private const MESSAGES = [
        7 => [
            'title' => 'Срок действия жетонов истекает',
            'body'  => 'Через 7 дней ваши жетоны сгорят. Проверьте баланс — если их уже достаточно, успейте забрать свой подарок при оформлении нового заказа.',
        ],
        1 => [
            'title' => 'Последний день ваших жетонов',
            'body'  => 'Завтра ваши накопленные жетоны сгорят. Проверьте баланс — если их уже достаточно, успейте забрать свой подарок при оформлении нового заказа.',
        ],
    ];

    public function handle(): int
    {
        foreach ([7, 1] as $days) {
            $this->notifyIn($days);
        }
        return Command::SUCCESS;
    }
 
    private function notifyIn(int $days): void
    {
        $targetDate = Carbon::today()->addDays($days);
        $msg        = self::MESSAGES[$days];
        $tokens = UserToken::query()
            ->where('spent', false)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', $targetDate)->get();
        if ($tokens->isEmpty()) {
            $this->info("Tokens ({$days}д): нет пользователей.");
            return;
        }
        $grouped = $tokens->groupBy('user_id');
        foreach ($grouped as $userId => $_) {
            $user = User::find($userId);
            if (!$user || !$user->device_token) {
                continue;
            }
            $notification = PushNotification::create([
                'title'        => $msg['title'],
                'body'         => $msg['body'],
                'scheduled_at' => now(),
                'is_sent'      => true,
                'is_global'    => false,
            ]);
            $notification->users()->attach($userId);
            dispatch(new SendPushNotificationJob($notification, [$userId]));
        }
        $this->info("Tokens ({$days}д): уведомлено {$grouped->count()} пользователей.");
    }
}