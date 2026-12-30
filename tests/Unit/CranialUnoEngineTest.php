<?php

namespace Tests\Unit;

use App\Services\CranialUnoEngine;
use DomainException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

class CranialUnoEngineTest extends TestCase
{
    #[TestWith([6])]
    #[TestWith([12])]
    public function test_deal_conserves_108_unique_cards_and_projects_only_own_hand(int $count): void
    {
        $engine = new CranialUnoEngine(new Randomizer(new Mt19937(512)));
        $state = $engine->deal(['a', 'b'], $count, 'round');
        $first = $engine->project($state, 'a', true);
        $second = $engine->project($state, 'b', true);

        $this->assertCount($count, $first['hand']);
        $this->assertCount($count, $second['hand']);
        $this->assertSame(107 - $count * 2, $first['draw_count']);
        $this->assertSame($first['top_card'], $second['top_card']);
        $this->assertFalse($first['top_hidden']);
        $this->assertSame([], array_intersect(array_column($first['hand'], 'id'), array_column($second['hand'], 'id')));
        $this->assertArrayNotHasKey('draw', $first);
        $this->assertArrayNotHasKey('hands', $first);
        $this->assertFalse($second['can_draw']);
    }

    public function test_play_draw_and_recycling_never_fabricate_or_lose_cards(): void
    {
        $engine = new CranialUnoEngine(new Randomizer(new Mt19937(451)));
        $state = $engine->deal(['a', 'b'], 12, 'round');
        for ($step = 0; $step < 400; $step++) {
            $ids = array_column(array_merge($state['draw'], $state['discard'], ...array_values($state['hands'])), 'id');
            $this->assertCount(108, $ids);
            $this->assertCount(108, array_unique($ids));
            $player = $state['turn_player_id'];
            $projection = $engine->project($state, $player, true);
            if ($state['hands']['a'] === [] || $state['hands']['b'] === []) {
                $this->assertFalse($projection['can_draw']);
                break;
            }
            if ($projection['playable_card_ids'] !== []) {
                $card = array_find($projection['hand'], fn (array $c): bool => $c['id'] === $projection['playable_card_ids'][0]);
                $engine->act($state, $player, ['type' => 'uno_play', 'card_id' => $card['id'], 'chosen_color' => $card['color'] === 'wild' ? 'blue' : null]);
                $this->assertSame($card['id'], $engine->project($state, 'a', true)['top_card']['id']);
                $this->assertSame($card['id'], $engine->project($state, 'b', true)['top_card']['id']);
            } else {
                $top = $projection['top_card'];
                $engine->act($state, $player, ['type' => $projection['can_pass'] ? 'uno_pass' : 'uno_draw']);
                $this->assertSame($top, $engine->project($state, $player, true)['top_card']);
            }
        }
    }

    private function card(string $id, string $color, string $value): array
    {
        return ['id' => $id, 'color' => $color, 'value' => $value, 'artwork_id' => $color.'-'.$value];
    }

    private function scenario(string $value): array
    {
        return ['turn_player_id' => 'a', 'active_color' => 'red', 'drawn_card_id' => null, 'drew' => false,
            'last_played_by' => null, 'play_sequence' => 0,
            'hands' => ['a' => [$this->card('play', 'red', $value), $this->card('keep', 'yellow', '8')], 'b' => [$this->card('opponent', 'green', '9')]],
            'draw' => [$this->card('draw1', 'blue', '4'), $this->card('draw2', 'green', '5')],
            'discard' => [$this->card('top', 'red', '3')]];
    }

    #[TestWith(['skip', 1])]
    #[TestWith(['reverse', 1])]
    #[TestWith(['draw2', 3])]
    public function test_two_player_action_returns_turn_and_penalty_to_correct_players(string $value, int $opponentCount): void
    {
        $engine = new CranialUnoEngine;
        $state = $this->scenario($value);

        $engine->act($state, 'a', ['type' => 'uno_play', 'card_id' => 'play']);

        $this->assertSame('a', $state['turn_player_id']);
        $this->assertCount($opponentCount, $state['hands']['b']);
        $this->assertSame(1, $state['play_sequence']);
    }

    public function test_drawn_card_is_the_only_playable_card_and_can_be_declined(): void
    {
        $engine = new CranialUnoEngine;
        $state = $this->scenario('8');
        $state['draw'][] = $this->card('new', 'red', '6');

        $engine->act($state, 'a', ['type' => 'uno_draw']);
        $projection = $engine->project($state, 'a', true);

        $this->assertSame(['new'], $projection['playable_card_ids']);
        $this->assertFalse($projection['can_draw']);
        $this->assertTrue($projection['can_pass']);
        $engine->act($state, 'a', ['type' => 'uno_pass']);
        $this->assertSame('b', $state['turn_player_id']);
        $this->assertSame('top', $engine->project($state, 'a', true)['top_card']['id']);
    }

    public function test_timeout_draws_one_playable_card_but_still_passes(): void
    {
        $engine = new CranialUnoEngine;
        $state = $this->scenario('8');
        $draw = $state['draw'];
        $card = $this->card('new', 'red', '6');
        $state['draw'][] = $card;
        $hands = $state['hands'];
        $hands['a'][] = $card;
        $top = $state['discard'];
        $this->assertTrue($engine->expireTurn($state));
        $this->assertSame($hands, $state['hands']);
        $this->assertSame($draw, $state['draw']);
        $this->assertSame('b', $state['turn_player_id']);
        $this->assertSame($top, $state['discard']);
        $this->assertFalse($state['drew']);
        $this->assertNull($state['drawn_card_id']);
    }

    public function test_timeout_with_empty_draw_pile_passes_without_fabricating_cards_and_freezes_empty_hands(): void
    {
        $engine = new CranialUnoEngine;
        $state = $this->scenario('8');
        $state['draw'] = [];
        $before = $state['hands'];
        $this->assertTrue($engine->expireTurn($state));
        $this->assertSame($before, $state['hands']);
        $this->assertSame('b', $state['turn_player_id']);
        $state['hands']['a'] = [];
        $this->assertFalse($engine->expireTurn($state));
        $this->assertSame('b', $state['turn_player_id']);
    }

    public function test_wrong_player_cannot_draw(): void
    {
        $engine = new CranialUnoEngine;
        $state = $this->scenario('8');
        $this->expectException(DomainException::class);

        $engine->act($state, 'b', ['type' => 'uno_draw']);
    }

    public function test_wild_four_is_rejected_when_active_colour_is_held(): void
    {
        $engine = new CranialUnoEngine;
        $state = $this->scenario('8');
        $state['hands']['a'][] = $this->card('wild', 'wild', 'wild4');
        $this->expectException(DomainException::class);

        $engine->act($state, 'a', ['type' => 'uno_play', 'card_id' => 'wild', 'chosen_color' => 'blue']);
    }

    public function test_empty_draw_pile_recycles_discard_except_public_top(): void
    {
        $engine = new CranialUnoEngine(new Randomizer(new Mt19937(9)));
        $state = $this->scenario('8');
        $state['draw'] = [];
        array_unshift($state['discard'], $this->card('recycle', 'blue', '5'));

        $engine->act($state, 'a', ['type' => 'uno_draw']);

        $this->assertSame('top', $engine->project($state, 'a', true)['top_card']['id']);
        $this->assertSame('recycle', $state['hands']['a'][2]['id']);
        $this->assertSame('b', $state['turn_player_id']);
    }
}
