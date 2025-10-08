<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bonus_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key_name', 50)->unique()->comment('Ключ настройки, например registration_bonus');
            $table->decimal('value', 12, 2)->default(0.00)->comment('Сумма бонуса');
            $table->integer('days_valid')->default(30)->comment('Срок действия бонуса (в днях)');
            $table->string('description')->nullable()->comment('Описание настройки');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bonus_settings');
    }
};
