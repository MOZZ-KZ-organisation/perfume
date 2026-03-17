<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificationResource;
use App\Models\PushNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = PushNotification::where('is_sent', true)->latest()->get();
        return NotificationResource::collection($notifications);
    }
}