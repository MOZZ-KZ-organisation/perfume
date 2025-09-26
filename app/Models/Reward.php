<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reward extends Model
{
    protected $fillable = [
        'product_id',
        'tokens_cost',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
