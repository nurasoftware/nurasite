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
        Schema::create('post_type_taxonomy_content', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_type_taxonomy_id')->nullable();
            $table->unsignedBigInteger('lang_id')->nullable();
            $table->string('name', 100)->nullable();
            $table->string('slug', 100)->nullable();
            $table->text('labels')->nullable();

            $table->foreign('post_type_taxonomy_id')->references('id')->on('post_type_taxonomies')->cascadeOnDelete();
            $table->foreign('lang_id')->references('id')->on('languages')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_type_taxonomy_content');
    }
};
