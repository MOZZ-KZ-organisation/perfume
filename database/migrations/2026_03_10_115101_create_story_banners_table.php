<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('story_banners', function (Blueprint $table) {
            $table->id();
            $table->integer('position')->default(0);
            $table->string('image');
            $table->string('link_type');
            $table->string('link_value');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_banners');
    }
};
