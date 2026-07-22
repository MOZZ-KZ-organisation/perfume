<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('delivery_type', ['pickup', 'courier'])->default('pickup');
            $table->unsignedBigInteger('user_address_id')->nullable();
            $table->string('cdek_number')->nullable();
            $table->string('cdek_order_uuid')->nullable();
            $table->decimal('delivery_price', 10, 2)->default(0);
            $table->timestamp('pickup_expires_at')->nullable()->after('delivery_price');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_type', 'user_address_id', 'waybill_id', 'waybill_name', 'delivery_price']);
        });
    }
};
