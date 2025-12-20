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
        Schema::create('post_taxonomy_content', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_taxonomy_id')->nullable();
            $table->unsignedBigInteger('lang_id')->nullable();
            $table->string('name', 250)->nullable();
            $table->string('slug', 250)->nullable();
            $table->string('url_path', 250)->nullable()->index();
            $table->text('description')->nullable();
            $table->text('meta_title')->nullable();
            $table->text('meta_description')->nullable();

            $table->foreign('post_taxonomy_id')->references('id')->on('post_taxonomies')->cascadeOnDelete();
            $table->foreign('lang_id')->references('id')->on('languages')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_taxonomy_content');
    }
};
