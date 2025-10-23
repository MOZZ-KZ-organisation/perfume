<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('segments', function (Blueprint $table) {
            $table->integer('max_age')->nullable()->after('min_age');
            $table->string('city')->nullable()->after('max_age');
            $table->integer('min_orders_count')->nullable()->after('city');
            $table->decimal('min_bonus_balance', 10, 2)->nullable()->after('min_orders_count');
            $table->integer('min_tokens')->nullable()->after('min_bonus_balance');
            $table->string('status')->default('all')->after('min_tokens');
            $table->integer('days_without_login')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('segments', function (Blueprint $table) {
            $table->dropColumn([
                'max_age',
                'city',
                'min_orders_count',
                'min_bonus_balance',
                'min_tokens',
                'status',
                'days_without_login',
            ]);
        });
    }
};
