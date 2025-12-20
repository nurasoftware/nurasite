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
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_type_id')->nullable();
            $table->unsignedBigInteger('media_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->integer('parent_id')->nullable(); // used for 'page' type only
            $table->string('status', 20);
            $table->boolean('sticky')->default(false);
            $table->integer('hits')->default(0);            
            $table->integer('like_count')->default(0);
            $table->integer('comment_count')->default(0);
            $table->boolean('disable_comments')->default(false);
            $table->boolean('disable_likes')->default(false);            
            $table->mediumtext('blocks')->nullable();
            $table->string('identificator', 32)->unique()->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('post_type_id')->references('id')->on('post_types')->nullOnDelete();
            $table->foreign('media_id')->references('id')->on('media')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posts');
        Schema::dropSoftDeletes();
    }
};
