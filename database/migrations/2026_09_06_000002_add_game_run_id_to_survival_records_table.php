<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('survival_records', function (Blueprint $table) {
            $table->foreignId('game_run_id')
                ->nullable()
                ->unique()
                ->after('user_id')
                ->constrained('game_runs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('survival_records', function (Blueprint $table) {
            $table->dropForeign(['game_run_id']);
            $table->dropUnique(['game_run_id']);
            $table->dropColumn('game_run_id');
        });
    }
};