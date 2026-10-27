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
use Illuminate\Foundation\Bus\Dispatchable;

class SendPushNotificationJob
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    protected PushNotification $notification;
    protected ?array $userIds;

    public function __construct(PushNotification $notification, ?array $userIds = null)
    {
        $this->notification = $notification;
        $this->userIds = $userIds;
    }

    public function handle(): void
    {
        $this->notification->update(['is_sent' => true]);
        $query = User::query()->whereNotNull('device_token');
        if (!empty($this->userIds)) {
            $query->whereIn('id', $this->userIds);
        }
        $tokens = $query->pluck('device_token')->unique()->values()->toArray();
        if (empty($tokens)) {
            \Log::info('FCM: нет доступных пользователей для уведомления.');
            return;
        }
        try {
            $client = new Client();
            $client->setAuthConfig(storage_path('app/firebase-service-account.json'));
            $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
            $accessToken = $client->fetchAccessTokenWithAssertion()['access_token'];
            $projectId = config('services.fcm.project_id');

            foreach ($tokens as $token) {
                try {
                    $response = Http::withToken($accessToken)->post(
                        "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send",
                        [
                            'message' => [
                                'token' => $token,
                                'notification' => [
                                    'title' => $this->notification->title,
                                    'body'  => $this->notification->body,
                                ],
                            ],
                        ]
                    );
                    if ($response->failed()) {
                        $body = $response->json();
                        $errorCode = $body['error']['details'][0]['errorCode'] ?? '';
                        if ($errorCode === 'UNREGISTERED') {
                            User::where('device_token', $token)->update(['device_token' => null]);
                            \Log::info("FCM: removed stale token {$token}");
                        } else {
                            \Log::warning("FCM failed for token {$token}: " . $response->body());
                        }
                    }
                } catch (\Throwable $e) {
                    \Log::error("FCM exception for token {$token}: " . $e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            \Log::error('FCM auth failed: ' . $e->getMessage());
        }
    }
}