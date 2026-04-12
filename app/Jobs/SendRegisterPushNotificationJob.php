<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\PushNotification;

class SendRegisterPushNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        protected User $user,
        protected int $bonusAmount,
        protected int $days
    ) {}

    public function handle(): void
    {
        $notification = PushNotification::create([
            'title' => 'Бонусы начислены',
            'body'  => "Вам начислены {$this->bonusAmount} бонусов за регистрацию. Они сгорят через {$this->days} дней.",
            'scheduled_at' => now(),
            'is_sent' => true,
            'is_global' => false,
        ]);
        $notification->users()->attach($this->user->id);
        dispatch(new SendPushNotificationJob($notification, [$this->user->id]));
    }
}
