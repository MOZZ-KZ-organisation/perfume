<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CdekZone extends Model
{
    protected $fillable = ['code', 'min_sum', 'max_sum'];

    public function prices()
    {
        return $this->hasMany(CdekZonePrice::class);
    }

    public static function detectByCdekSum(float $sum): self
    {
        return self::where('min_sum', '<=', $sum)
            ->where(fn ($q) =>
                $q->where('max_sum', '>=', $sum)
                  ->orWhereNull('max_sum')
            )
            ->firstOrFail();
    }
}