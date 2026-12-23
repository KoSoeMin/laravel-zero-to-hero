<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('creator_id')->nullable();
        });

        DB::table('tasks')->whereNull('creator_id')->update([
            'creator_id' => DB::raw('(select user_id from projects where projects.id = tasks.project_id)'),
        ]);

        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('creator_id')->nullable(false)->change();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->index('creator_id');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreign('creator_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['creator_id']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['creator_id']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('creator_id');
        });
    }
};
