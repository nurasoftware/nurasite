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
        Schema::create('blocks_content', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('block_id');
            $table->unsignedBigInteger('lang_id')->nullable();
            $table->mediumText('content')->nullable();
            $table->text('header')->nullable();

            $table->foreign('block_id')->references('id')->on('blocks')->cascadeOnDelete();
            $table->foreign('lang_id')->references('id')->on('languages')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blocks_content');
    }
};
