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
        Schema::create('theme_menu_content', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('menu_id');
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('lang_id');
            $table->string('label', 200)->nullable();
            $table->timestamps();

            $table->foreign('menu_id')->references('id')->on('theme_menus')->cascadeOnDelete();
            $table->foreign('item_id')->references('id')->on('theme_menu_items')->cascadeOnDelete();
            $table->foreign('lang_id')->references('id')->on('languages')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('theme_menu_content');
    }
};
