<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Logo extends Model
{
    protected $fillable = ['image'];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): string
    {
        return asset(url(Storage::url($this->image)));
    }
}