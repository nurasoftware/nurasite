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
        Schema::create('theme_footer_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('block_type', 25);
            $table->unsignedBigInteger('footer_id');
            $table->string('destination', 100);
            $table->tinyInteger('layout');
            $table->tinyInteger('col');
            $table->tinyInteger('position')->default(0);
            $table->text('settings')->nullable();
            $table->string('label', 100)->nullable();
            $table->boolean('hidden')->default(false);
            $table->timestamps();

            $table->foreign('footer_id')->references('id')->on('theme_footers')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('theme_footer_blocks');
    }
};
