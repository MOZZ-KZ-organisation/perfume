<?php

namespace App\Jobs;

use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class SendPushNotificationJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    protected $notification;

    public function __construct(PushNotification $notification)
    {
        $this->notification = $notification;
    }

    public function handle()
    {
        $query = User::query()->whereNotNull('device_token');
        $users = $query->pluck('device_token')->toArray();
        if (empty($users)) {
            return;
        }
        $fcmKey = config('services.fcm.server_key');
        foreach ($users as $token) {
            Http::withHeaders([
                'Authorization' => 'key=' . $fcmKey,
                'Content-Type'  => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', [
                'to' => $token,
                'notification' => [
                    'title' => $this->notification->title,
                    'body'  => $this->notification->body,
                ],
                'data' => [
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ],
            ]);
        }
        $this->notification->update(['is_sent' => true]);
    }
}
