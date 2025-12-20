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
        Schema::create('post_taxonomy_relations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('post_taxonomy_id');           
            $table->unsignedBigInteger('post_type_taxonomy_id')->nullable();        

            $table->foreign('post_id')->references('id')->on('posts')->onDelete('cascade');
            $table->foreign('post_taxonomy_id')->references('id')->on('post_taxonomies')->onDelete('cascade');
            $table->foreign('post_type_taxonomy_id')->references('id')->on('post_type_taxonomies')->nullonDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_taxonomy_relations');
    }
};