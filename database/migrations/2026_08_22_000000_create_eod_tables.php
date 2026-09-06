<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('source_key')->unique();
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('category');
            $table->integer('hunger_recovery')->default(0);
            $table->decimal('instant_death_rate', 5, 2)->default(0);
            $table->integer('condition_change')->default(0);
            $table->json('special_effect')->nullable();
            $table->unsignedInteger('field_spawn_weight')->default(0);
            $table->timestamps();
        });

        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('output_item_id')->constrained('items')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('recipe_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained('recipes')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->unsignedTinyInteger('quantity')->default(1);
            $table->timestamps();
            $table->unique(['recipe_id', 'item_id']);
        });

        Schema::create('user_crafted_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'item_id']);
        });

        Schema::create('survival_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('survival_days');
            $table->string('end_reason');
            $table->timestamp('recorded_at')->useCurrent();
            $table->index(['user_id', 'survival_days']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survival_records');
        Schema::dropIfExists('user_crafted_items');
        Schema::dropIfExists('recipe_ingredients');
        Schema::dropIfExists('recipes');
        Schema::dropIfExists('items');
    }
};
