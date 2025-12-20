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
        Schema::create('post_taxonomies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_type_taxonomy_id')->nullable();
            $table->unsignedBigInteger('post_type_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('parent_id')->nullable();
            $table->string('tree_ids', 250)->nullable();
            $table->boolean('active')->default(false);
            $table->smallInteger('position')->nullable();
            $table->unsignedBigInteger('media_id')->nullable();
            $table->string('icon', 250)->nullable();
            $table->integer('count_posts')->nullable();
            $table->integer('count_tree_posts')->nullable();
            $table->timestamps();

            $table->foreign('media_id')->references('id')->on('media')->cascadeOnDelete();
            $table->foreign('post_type_taxonomy_id')->references('id')->on('post_type_taxonomies')->nullOnDelete();
            $table->foreign('post_type_id')->references('id')->on('post_types')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_taxonomies');
    }
};
