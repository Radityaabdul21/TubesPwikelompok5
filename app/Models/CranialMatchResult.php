<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CranialMatchResult extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'cranial_room_id', 'match_index', 'winner_player_id', 'scores', 'answer_reviews',
        'duration_ms', 'scanned_materials',
    ];

    protected function casts(): array
    {
        return [
            'scores' => 'array',
            'answer_reviews' => 'array',
            'duration_ms' => 'integer',
            'scanned_materials' => 'array',
        ];
    }
}
