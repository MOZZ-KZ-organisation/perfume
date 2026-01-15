<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reward_id')->constrained('rewards')
                ->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->index('reward_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_options');
    }
};
