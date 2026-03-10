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

    protected static function booted()
    {
        static::saving(function ($banner) {
            $linkValue = null;
            switch ($banner->link_type) {
                case 'product':
                    $linkValue = $banner->product_id;
                    break;
                case 'collection':
                    $linkValue = $banner->collection_id;
                    break;
                case 'giveaway':
                    $linkValue = $banner->giveaway_id;
                    break;
                case 'reward':
                    $linkValue = $banner->reward_id;
                    break;
            }
            $banner->link_value = $linkValue;
        });
    }
}