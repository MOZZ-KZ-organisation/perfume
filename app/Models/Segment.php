<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Segment extends Model
{
    protected $fillable = ['name', 'conditions'];

    protected $casts = [
        'conditions' => 'array',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class);
    }
}