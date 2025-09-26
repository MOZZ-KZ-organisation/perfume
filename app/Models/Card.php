<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Card extends Model
{
    protected $fillable = [
        'user_id',
        'token',
        'last_digits',
        'brand',
        'holder',
        'expires_at',
        'is_default',
    ];

    protected $casts = [
        'expires_at' => 'date',
        'is_default' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
