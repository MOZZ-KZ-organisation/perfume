<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Reward extends Model
{
    protected $fillable = [
        'title',
        'description',
        'tokens_cost',
        'position',
        'has_options',
    ];

    protected $casts = [
        'has_options' => 'boolean',
    ];

    public function images()
    {
        return $this->hasMany(RewardImage::class)->orderBy('position');
    }

    public function options()
    {
        return $this->hasMany(RewardOption::class);
    }

    public function orders()
    {
        return $this->belongsToMany(
            Order::class,'order_rewards')
        ->withPivot([
            'tokens_cost',
            'reward_option_id',
        ])->withTimestamps();
    }

    public function claims()
    {
        return $this->hasMany(RewardClaim::class);
    }

    protected static function booted()
    {
        static::creating(function ($reward) {
            if (!$reward->position) {
                $reward->position = Reward::max('position') + 1;
            }
        });
        static::saved(function (Reward $reward) {
            $request = request();
            if (!$request) {
                return;
            }
            if ($request->filled('deleted_images')) {
                $ids = json_decode($request->deleted_images, true);
                if (is_array($ids) && count($ids)) {
                    $images = $reward->images()
                        ->whereIn('id', $ids)
                        ->get();
                    foreach ($images as $image) {
                        Storage::disk('public')->delete($image->path);
                        $image->delete();
                    }
                }
            }
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    $path = $file->store('rewards', 'public');
                    $reward->images()->create([
                        'path' => $path,
                        'position' => $reward->images()->max('position') + 1,
                    ]);
                }
            }
            if (!$reward->has_options) {
                $reward->options()->delete();
                return;
            }
            if ($request->filled('options')) {
                $options = is_array($request->options)
                    ? $request->options
                    : json_decode($request->options, true);
                $reward->options()->delete();
                foreach ($options as $name) {
                    if (!empty(trim($name))) {
                        $reward->options()->create([
                            'name' => trim($name),
                        ]);
                    }
                }
            }
        });
        static::deleting(function (Reward $reward) {
            foreach ($reward->images as $image) {
                Storage::disk('public')->delete($image->path);
            }
            $reward->options()->delete();
        });
    }

    public function scopeOrdered($q)
    {
        $q->orderBy('position');
    }
}
