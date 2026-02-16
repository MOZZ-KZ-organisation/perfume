<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_price_intervals', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('min_order_sum');
            $table->unsignedInteger('max_order_sum')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_price_intervals');
    }
};
