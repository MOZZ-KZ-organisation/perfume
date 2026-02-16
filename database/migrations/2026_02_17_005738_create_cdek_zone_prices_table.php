<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cdek_zone_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cdek_zone_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_price_interval_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('delivery_price');
            $table->timestamps();
            $table->unique(['cdek_zone_id', 'delivery_price_interval_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cdek_zone_prices');
    }
};
