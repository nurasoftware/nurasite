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
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('group', 50);
            $table->string('name', 50);
            $table->string('slug', 50)->unique();
            $table->string('status', 20)->default('inactive');
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->boolean('can_be_homepage_source')->default(false);
            $table->mediumInteger('position')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('modules');
    }
};
