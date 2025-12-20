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
        Schema::create('theme_layouts', function (Blueprint $table) {
            $table->id();
            $table->string('label', 100);
            $table->boolean('has_top_section')->default(false);
            $table->boolean('has_bottom_section')->default(false);
            $table->string('sidebar', 25)->nullable();
            $table->string('bg_color_top', 25)->nullable();
            $table->string('bg_color_bottom', 25)->nullable();
            $table->string('bg_color_sidebar', 25)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('theme_layouts');
    }
};
