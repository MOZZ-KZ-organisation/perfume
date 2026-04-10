<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PushNotification extends Model
{
    protected $fillable = [
        'title', 'body', 'scheduled_at', 'is_sent',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'notification_user');
    }
}
