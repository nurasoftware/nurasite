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
        Schema::table('permissions', function (Blueprint $table) {
            $table->string('label', 50)->after('name')->nullable();
            $table->text('description')->after('label')->nullable();
            $table->unsignedBigInteger('post_type_id')->after('description')->nullable();
            $table->boolean('is_core')->after('post_type_id')->default(false);
            $table->string('module_group', 50)->after('description')->nullable();
            $table->string('module', 50)->after('module_group')->nullable();
            $table->text('actions')->after('module')->nullable();
            $table->boolean('attention')->after('actions')->default(false);

            $table->foreign('post_type_id')->references('id')->on('post_types')->nullOnDelete();
        });
        Schema::table('roles', function (Blueprint $table) {
            $table->string('label', 50)->after('name')->nullable();
            $table->text('description')->after('label')->nullable();
            $table->boolean('is_core')->after('description')->default(false);
            $table->string('group', 25)->after('is_core')->default(false);
            $table->string('module', 25)->after('group')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropColumn('label');
            $table->dropColumn('description');
            $table->dropColumn('post_type_id');
            $table->dropColumn('is_core');
            $table->dropColumn('module_group');
            $table->dropColumn('module');
            $table->dropColumn('actions');
            $table->dropColumn('attention');
        });

        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('label');
            $table->dropColumn('description');
            $table->dropColumn('is_core');
            $table->dropColumn('group');
            $table->dropColumn('module');
        });
    }
};
