<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('current_item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->unsignedInteger('day')->default(0);
            $table->unsignedInteger('hunger')->default(25);
            $table->unsignedInteger('health')->default(50);
            $table->unsignedInteger('max_hunger')->default(100);
            $table->unsignedInteger('max_health')->default(100);
            $table->unsignedInteger('max_bag')->default(3);
            $table->json('bag_item_ids')->nullable();
            $table->unsignedTinyInteger('passes')->default(0);
            $table->unsignedTinyInteger('medicine_turns')->default(0);
            $table->json('bonus_days')->nullable();
            $table->decimal('danger_luck', 5, 2)->default(0);
            $table->decimal('good_luck', 5, 2)->default(0);
            $table->unsignedInteger('reroll_tickets')->default(0);
            $table->json('logs')->nullable();
            $table->boolean('game_over')->default(false);
            $table->string('end_reason')->nullable();
            $table->text('end_description')->nullable();
            $table->unsignedInteger('turn')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_runs');
    }
};
