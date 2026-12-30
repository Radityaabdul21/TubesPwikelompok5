<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CranialLearningCatalog
{
    public const TABLE = 'cranial_learning_notes';

    public function canEdit(): bool
    {
        return Schema::hasTable(self::TABLE) && Schema::hasColumn(self::TABLE, 'function');
    }

    public function cards(bool $canEdit): array
    {
        $cards = config('cranial_learning', []);
        $overrides = [];
        if (Schema::hasTable(self::TABLE)) {
            $columns = $canEdit ? ['nerve_number', 'function', 'explanation'] : ['nerve_number', 'explanation'];
            $overrides = DB::table(self::TABLE)->get($columns)->keyBy('nerve_number')->all();
        }

        foreach ($cards as $number => $card) {
            $override = $overrides[$number] ?? null;
            $card['nerve_number'] = $number;
            $card['function'] = $override->function ?? $card['function'];
            $card['explanation'] = $override->explanation ?? '';
            $cards[$number] = $card;
        }

        return $cards;
    }
}
