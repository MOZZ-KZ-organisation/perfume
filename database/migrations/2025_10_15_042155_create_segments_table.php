<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('segments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('days_without_purchase')->nullable(); // не покупали X дней
            $table->integer('min_total_spent')->nullable(); // сумма всех покупок больше X
            $table->integer('min_age')->nullable(); // возраст больше X
            $table->enum('gender', ['all', 'male', 'female'])->default('all');
            $table->json('product_ids')->nullable(); // покупали определённые товары
            $table->timestamps();
        });
        Schema::create('segment_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('segment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('segment_user');
        Schema::dropIfExists('segments');
    }
};
