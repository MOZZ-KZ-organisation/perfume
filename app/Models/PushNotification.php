<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PushNotification extends Model
{
    protected $fillable = [
        'title', 'body', 'scheduled_at', 'is_sent', 'is_global',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
    ];

    protected $attributes = [
        'is_global' => true,
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'notification_user');
    }
}
