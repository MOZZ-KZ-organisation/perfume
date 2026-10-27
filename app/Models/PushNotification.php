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

    protected static function booted()
    {
        static::creating(function ($n) {
            $exists = static::where('title', $n->title)
                ->where('body', $n->body)
                ->where('created_at', '>=', now()->subMinutes(10))
                ->exists();
            if ($exists) {
                throw new \RuntimeException('Такое уведомление уже создано');
            }
        });
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'notification_user');
    }
}
