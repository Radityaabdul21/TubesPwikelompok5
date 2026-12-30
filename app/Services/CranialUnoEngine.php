<?php

namespace App\Services;

use DomainException;
use Random\Randomizer;

/** Existing two-player baseline; custom cards, stacking and UNO challenges are not invented. */
class CranialUnoEngine
{
    public const COLORS = ['red', 'yellow', 'blue', 'green'];

    public function __construct(private ?Randomizer $random = null) {}

    public function deal(array $players, int $count, string $round): array
    {
        if (count($players) !== 2 || count(array_unique($players)) !== 2 || ! in_array($count, [6, 12], true)) {
            throw new DomainException('UNO memerlukan dua pemain dan 6/12 kartu per pemain.');
        }
        $deck = [];
        $id = 0;
        foreach (self::COLORS as $color) {
            $deck[] = $this->card($round, $id++, $color, '0');
            foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9', 'skip', 'reverse', 'draw2'] as $value) {
                for ($copy = 0; $copy < 2; $copy++) {
                    $deck[] = $this->card($round, $id++, $color, $value);
                }
            }
        }
        for ($copy = 0; $copy < 4; $copy++) {
            $deck[] = $this->card($round, $id++, 'wild', 'wild');
            $deck[] = $this->card($round, $id++, 'wild', 'wild4');
        }
        $this->shuffle($deck);
        $opening = array_find_key($deck, fn (array $c): bool => ctype_digit($c['value']));
        $top = $deck[$opening];
        array_splice($deck, $opening, 1);
        $state = ['draw' => $deck, 'discard' => [$top], 'hands' => [$players[0] => [], $players[1] => []],
            'turn_player_id' => $players[0], 'active_color' => $top['color'], 'drawn_card_id' => null,
            'drew' => false, 'last_played_by' => null, 'play_sequence' => 0];
        for ($i = 0; $i < $count; $i++) {
            foreach ($players as $player) {
                $this->take($state, $player);
            }
        }
        $state['drawn_card_id'] = null;

        return $state;
    }

    private function card(string $round, int $id, string $color, string $value): array
    {
        return ['id' => $round.'-u'.$id, 'color' => $color, 'value' => $value, 'artwork_id' => $color.'-'.$value];
    }

    private function shuffle(array &$cards): void
    {
        $this->random ??= new Randomizer;
        $cards = $this->random->shuffleArray($cards);
    }

    private function emptyHand(array $state): bool
    {
        return in_array([], $state['hands'], true);
    }

    private function take(array &$state, string $player): bool
    {
        if ($state['draw'] === [] && count($state['discard']) > 1) {
            $top = array_pop($state['discard']);
            $state['draw'] = $state['discard'];
            $state['discard'] = [$top];
            $this->shuffle($state['draw']);
        }
        if ($state['draw'] === []) {
            return false;
        }
        $card = array_pop($state['draw']);
        $state['hands'][$player][] = $card;
        $state['drawn_card_id'] = $card['id'];

        return true;
    }

    private function legal(array $state, string $player, array $card): bool
    {
        if ($state['turn_player_id'] !== $player || $this->emptyHand($state) || ($state['drew'] && $card['id'] !== $state['drawn_card_id'])) {
            return false;
        }
        if ($card['value'] === 'wild4') {
            return ! array_any($state['hands'][$player], fn (array $c): bool => $c['color'] === $state['active_color']);
        }

        return $card['color'] === 'wild' || $card['color'] === $state['active_color'] || $card['value'] === $state['discard'][array_key_last($state['discard'])]['value'];
    }

    private function next(array &$state): void
    {
        $state['turn_player_id'] = array_find(array_keys($state['hands']), fn (string $id): bool => $id !== $state['turn_player_id']);
        $state['drew'] = false;
        $state['drawn_card_id'] = null;
    }

    public function expireTurn(array &$state): bool
    {
        if ($this->emptyHand($state)) {
            return false;
        }
        if (! $state['drew']) {
            $this->take($state, $state['turn_player_id']);
        }
        $this->next($state);

        return true;
    }

    public function act(array &$state, string $player, array $action): void
    {
        if (! in_array($action['type'], ['uno_draw', 'uno_pass', 'uno_play'], true) || $state['turn_player_id'] !== $player || $this->emptyHand($state)) {
            throw new DomainException('Bukan giliran atau jenis aksi UNO yang sah.');
        }
        if ($action['type'] === 'uno_draw') {
            if ($state['drew']) {
                throw new DomainException('Hanya satu tarikan per giliran.');
            }
            $state['drew'] = true;
            if (! $this->take($state, $player) || ! $this->legal($state, $player, $state['hands'][$player][array_key_last($state['hands'][$player])])) {
                $this->next($state);
            }

            return;
        }
        if ($action['type'] === 'uno_pass') {
            if (! $state['drew']) {
                throw new DomainException('Lewati hanya berlaku untuk kartu tarikan.');
            }
            $this->next($state);

            return;
        }
        $index = array_find_key($state['hands'][$player], fn (array $c): bool => $c['id'] === ($action['card_id'] ?? null));
        $card = $index === null ? null : $state['hands'][$player][$index];
        $color = $action['chosen_color'] ?? null;
        if ($card === null || ! $this->legal($state, $player, $card) || ($card['color'] === 'wild' ? ! in_array($color, self::COLORS, true) : $color !== null)) {
            throw new DomainException('Kartu atau pilihan warna tidak sah.');
        }
        array_splice($state['hands'][$player], $index, 1);
        $state['discard'][] = $card;
        $state['active_color'] = $card['color'] === 'wild' ? $color : $card['color'];
        $state['last_played_by'] = $player;
        $state['play_sequence']++;
        $penalty = match ($card['value']) {
            'draw2' => 2, 'wild4' => 4, default => 0
        };
        $other = array_find(array_keys($state['hands']), fn (string $id): bool => $id !== $player);
        for ($i = 0; $i < $penalty; $i++) {
            $this->take($state, $other);
        }
        if ($penalty === 0 && ! in_array($card['value'], ['skip', 'reverse'], true)) {
            $this->next($state);
        } else {
            $state['drew'] = false;
            $state['drawn_card_id'] = null;
        }
    }

    public function project(array $state, string $player, bool $playing): array
    {
        $can = $playing && $state['turn_player_id'] === $player && ! $this->emptyHand($state);

        return ['owner_player_id' => $player, 'turn_player_id' => $state['turn_player_id'], 'active_color' => $state['active_color'],
            'turn_ends_at_ms' => $playing && ! $this->emptyHand($state) ? ($state['turn_ends_at_ms'] ?? 0) : 0,
            'top_card' => $state['discard'][array_key_last($state['discard'])], 'top_hidden' => false,
            'hand' => array_values($state['hands'][$player]), 'draw_count' => count($state['draw']),
            'drawn_card_id' => $can && $state['drew'] ? $state['drawn_card_id'] : null,
            'can_draw' => $can && ! $state['drew'], 'can_pass' => $can && $state['drew'],
            'last_played_by' => $state['last_played_by'], 'play_sequence' => $state['play_sequence'],
            'playable_card_ids' => $can ? array_values(array_column(array_filter($state['hands'][$player], fn (array $c): bool => $this->legal($state, $player, $c)), 'id')) : []];
    }
}
