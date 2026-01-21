<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Giveaway extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'description',
        'photo',
        'start_at',
        'end_at',
        'is_archived',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'is_archived' => 'boolean',
    ];

    public function tokens()
    {
        return $this->hasMany(UserToken::class, 'giveaway_id');
    }
}