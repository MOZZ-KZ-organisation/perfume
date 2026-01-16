<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('reward_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('reward_option_id')
                ->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('tokens_cost');
            $table->timestamps();
            $table->unique(['order_id', 'reward_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_rewards');
    }
};
