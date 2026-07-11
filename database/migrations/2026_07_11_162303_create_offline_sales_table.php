<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('offline_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('point_id')->nullable()->comment('ID торговой точки Paloma365');
            $table->string('point_name')->nullable()->comment('Название точки');
            $table->decimal('amount', 10, 2)->comment('Итоговая сумма покупки (без скидки)');
            $table->decimal('bonus_used', 10, 2)->default(0)->comment('Списано бонусов');
            $table->decimal('paid_amount', 10, 2)->comment('Фактически оплачено (amount - bonus_used)');
            $table->decimal('cashback_earned', 10, 2)->default(0)->comment('Начислено кэшбэка');
            $table->integer('tokens_earned')->default(0)->comment('Начислено жетонов');
            $table->string('loyalty_qr_token')->nullable()->index()->comment('QR-токен клиента (для аудита)');
            $table->string('payment_method')->default('unknown')->comment('kaspi / card / cash');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offline_sales');
    }
};
