<?php

namespace App\Jobs;

use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Google\Client;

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
        $users = User::query()
            ->whereNotNull('device_token')->pluck('device_token')->toArray();
        if (empty($users)) {
            return;
        }
        $client = new Client();
        $client->setAuthConfig(storage_path('app/firebase-service-account.json'));
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
        $accessToken = $client->fetchAccessTokenWithAssertion()['access_token'];
        $projectId = config('services.fcm.project_id');
        foreach ($users as $token) {
            $response = Http::withToken($accessToken)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $this->notification->title,
                            'body'  => $this->notification->body,
                        ],
                        'data' => [
                            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                        ],
                    ],
                ]);
            if ($response->failed()) {
                \Log::error('FCM send failed', [
                    'token' => $token,
                    'response' => $response->json(),
                ]);
            }
        }
        $this->notification->update(['is_sent' => true]);
    }
}
