<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoryBanner extends Model
{
    protected $fillable = [
        'image',
        'link_type',
        'link_value'
    ];
}