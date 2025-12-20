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
        Schema::create('post_type_taxonomies', function (Blueprint $table) {
            $table->id();            
            $table->unsignedBigInteger('post_type_id')->nullable();
            $table->boolean('hierarchical')->default(false);
            $table->boolean('active')->default(false);
            $table->smallInteger('position')->nullable();
            $table->boolean('admin_filter')->default(true);
            $table->integer('count_posts')->default(0);
            $table->timestamps();

            $table->foreign('post_type_id')->references('id')->on('post_types')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_type_taxonomies');
    }
};
