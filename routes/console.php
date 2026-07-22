<?php

use App\Jobs\SendPushNotificationJob;
use App\Models\PushNotification;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bonus:birthday')->dailyAt('00:10');

Schedule::call(function () {
    $notifications = PushNotification::where('is_sent', false)
        ->where('scheduled_at', '<=', now())
        ->get();
    foreach ($notifications as $notification) {
        $notification->update(['is_sent' => true]);
        dispatch_sync(new SendPushNotificationJob($notification));
    }
})->everyMinute()->name('send-push-notifications')->withoutOverlapping();

Schedule::command('segments:update')->dailyAt('03:00');
// Schedule::command('exline:create-daily-pickup')->dailyAt('23:59');
Schedule::command('tokens:assign-giveaways')->everyTenMinutes();
Schedule::command('bonus:expire-promo')->dailyAt('00:00');
Schedule::command('orders:cancel-expired-pickup')->everyFifteenMinutes();

Schedule::command('bonus:notify-expiring')->dailyAt('11:00');
Schedule::command('tokens:notify-expiring')->dailyAt('11:00');