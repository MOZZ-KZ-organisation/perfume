<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Models\PushNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $notifications = PushNotification::query()
            ->where('is_sent', true)
            ->where(function ($query) use ($user) {
                $query->where('is_global', true)
                    ->orWhereHas('users', function ($q) use ($user) {
                        $q->where('user_id', $user->id);
                    });
            })->latest()->get();
        return NotificationResource::collection($notifications);
    }
}