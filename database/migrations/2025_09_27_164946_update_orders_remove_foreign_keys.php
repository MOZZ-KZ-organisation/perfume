<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['card_id']);
            $table->dropForeign(['pickup_point_id']);
            $table->unsignedBigInteger('user_id')->change();
            $table->unsignedBigInteger('card_id')->nullable()->change();
            $table->unsignedBigInteger('pickup_point_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('card_id')->references('id')->on('cards')->nullOnDelete();
            $table->foreign('pickup_point_id')->references('id')->on('pickup_points')->nullOnDelete();
        });
    }
};
