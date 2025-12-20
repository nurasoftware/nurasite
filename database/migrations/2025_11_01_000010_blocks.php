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
        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->string('type', 25)->nullable();            
            $table->unsignedBigInteger('post_id')->nullable();
            $table->unsignedBigInteger('footer_id')->nullable();
            $table->unsignedBigInteger('layout_id')->nullable();
            $table->string('source')->nullable();
            $table->unsignedBigInteger('theme_id')->nullable();
            $table->string('label', 100)->nullable();            
            $table->integer('position')->default(0);
            $table->boolean('hidden')->default(false);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('settings')->nullable();
            $table->timestamps();

            $table->foreign('footer_id')->references('id')->on('theme_footers')->nullOnDelete();
            $table->foreign('post_id')->references('id')->on('posts')->nullOnDelete();            
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blocks');
    }
};
