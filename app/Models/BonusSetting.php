<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BonusSetting extends Model
{
    protected $fillable = ['key_name', 'value', 'days_valid', 'description'];

    public static function getValue($key)
    {
        return static::where('key_name', $key)->value('value');
    }

    public static function getDays($key)
    {
        return static::where('key_name', $key)->value('days_valid');
    }
}
