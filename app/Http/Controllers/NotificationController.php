<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Models\PushNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = PushNotification::query()
            ->where('is_sent', true)->latest()->all();
        return NotificationResource::collection($notifications);
    }
}