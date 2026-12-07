<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_key',
        'legacy_id',
        'name',
        'description',
        'category',
        'hunger_recovery',
        'instant_death_rate',
        'condition_change',
        'special_effect',
        'field_spawn_weight',
    ];

    protected function casts(): array
    {
        return [
            'legacy_id' => 'integer',
            'hunger_recovery' => 'integer',
            'condition_change' => 'integer',
            'field_spawn_weight' => 'integer',
            'special_effect' => 'array',
            'instant_death_rate' => 'decimal:2',
        ];
    }

    public function recipesAsOutput(): HasMany
    {
        return $this->hasMany(Recipe::class, 'output_item_id');
    }

    public function recipeIngredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }

    public function craftedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_crafted_items')->withTimestamps();
    }
}
