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
        Schema::create('post_types', function (Blueprint $table) {
            $table->id();
            $table->string('type', 50);
            $table->boolean('show_in_admin_menu')->default(true);
            $table->boolean('internal_only')->default(false);
            $table->string('admin_menu_icon', 200)->nullable();
            $table->boolean('core')->default(false);
            $table->boolean('active')->default(false);
            $table->boolean('allow_block_type')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_types');
    }
};
