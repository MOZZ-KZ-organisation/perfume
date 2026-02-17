<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_addresses', function (Blueprint $table) {
            $table->unsignedTinyInteger('cdek_zone_id')->nullable()->after('cdek_city_code');
            $table->unsignedSmallInteger('cdek_period_min')->nullable();
            $table->unsignedSmallInteger('cdek_period_max')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('user_addresses', function (Blueprint $table) {
            $table->dropColumn('cdek_zone_id');
        });
    }
};
