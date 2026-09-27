<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'current_item_id',
        'day',
        'hunger',
        'health',
        'max_hunger',
        'max_health',
        'max_bag',
        'bag_item_ids',
        'passes',
        'medicine_turns',
        'bonus_days',
        'danger_luck',
        'good_luck',
        'reroll_tickets',
        'logs',
        'game_over',
        'end_reason',
        'end_description',
        'turn',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'current_item_id' => 'integer',
            'day' => 'integer',
            'hunger' => 'integer',
            'health' => 'integer',
            'max_hunger' => 'integer',
            'max_health' => 'integer',
            'max_bag' => 'integer',
            'bag_item_ids' => 'array',
            'passes' => 'integer',
            'medicine_turns' => 'integer',
            'bonus_days' => 'array',
            'reroll_tickets' => 'integer',
            'logs' => 'array',
            'turn' => 'integer',
            'danger_luck' => 'float',
            'good_luck' => 'float',
            'game_over' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currentItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'current_item_id');
    }
}