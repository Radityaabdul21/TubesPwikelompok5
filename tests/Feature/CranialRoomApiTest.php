<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\CranialRoom;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CranialRoomApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function pair(int $cards = 6): array
    {
        $a = $this->postJson('/api/rooms', ['name' => 'Alpha', 'total_cards' => $cards])->assertCreated()->json('data');
        $b = $this->postJson('/api/rooms/join', ['name' => 'Beta', 'code' => strtolower($a['state']['code'])])->assertOk()->json('data');

        return [$a, $b];
    }

    private function state(array $client): array
    {
        return $this->withToken($client['access_token'])->getJson('/api/rooms/'.$client['room_id'].'/state')->assertOk()->json('data');
    }

    private function payload(array $client, string $type, array $extra = []): array
    {
        $state = $this->state($client);

        return array_merge(['action_id' => (string) Str::uuid(), 'type' => $type, 'expected_version' => $state['version'],
            'round_id' => $state['round_id'], 'question_instance_id' => $state['question']['instance_id'] ?? null], $extra);
    }

    private function action(array $client, string $type, array $extra = []): TestResponse
    {
        $payload = $this->payload($client, $type, $extra);

        return $this->withToken($client['access_token'])->postJson('/api/rooms/'.$client['room_id'].'/actions', $payload);
    }

    private function start(int $cards = 6, ?int $limit = null): array
    {
        [$a, $b] = $this->pair($cards);
        $this->action($a, 'ready')->assertOk();
        $this->action($b, 'ready')->assertOk();
        $extra = ['total_cards' => $cards];
        if ($limit !== null) {
            $extra['question_limit'] = $limit;
        }
        $this->action($a, 'start', $extra)->assertOk();

        return [$a, $b];
    }

    private function counts(array $client, int $first, int $second): void
    {
        $room = CranialRoom::query()->findOrFail($client['room_id']);
        $state = $room->state;
        // These scan/phase tests arrange fixed hand counts, independently of turn-timeout tests.
        unset($state['uno']['turn_ends_at_ms']);
        foreach ([$first, $second] as $index => $count) {
            $id = $state['players'][$index]['id'];
            while (count($state['uno']['hands'][$id]) > $count) {
                $state['uno']['draw'][] = array_pop($state['uno']['hands'][$id]);
            }
            $state['players'][$index]['remaining_cards'] = $count;
        }
        $room->update(['state' => $state]);
    }

    public function test_uno_timeout_draws_once_at_ten_seconds_then_passes(): void
    {
        $this->freezeTime();
        [$a, $b] = $this->start();
        $initial = $this->state($a);
        $this->assertSame(70000, $initial['phase_ends_at_ms'] - $initial['server_time_ms']);
        $this->assertSame(10000, $initial['uno']['turn_ends_at_ms'] - $initial['server_time_ms']);
        $this->travel(9)->seconds();
        $this->assertSame($a['player_id'], $this->state($a)['uno']['turn_player_id']);
        $this->travel(1)->seconds();
        $expired = $this->state($a);
        $this->assertCount(7, $expired['uno']['hand']);
        $this->assertSame($b['player_id'], $expired['uno']['turn_player_id']);
        $this->assertSame($initial['uno']['draw_count'] - 1, $expired['uno']['draw_count']);
        $this->assertSame($initial['phase_ends_at_ms'], $expired['phase_ends_at_ms']);
        $this->assertSame($expired['version'], $this->state($b)['version']);
        $this->travel(13)->seconds();
        $late = $this->state($a);
        $this->assertSame([7, 7], array_column($late['players'], 'remaining_cards'));
        $this->assertSame($a['player_id'], $late['uno']['turn_player_id']);
        $this->assertSame(7000, $late['uno']['turn_ends_at_ms'] - $late['server_time_ms']);
    }

    public function test_late_uno_action_cannot_draw_a_second_card(): void
    {
        $this->freezeTime();
        [$a, $b] = $this->start();
        $payload = $this->payload($a, 'uno_draw');
        $this->travel(10)->seconds();
        $this->withToken($a['access_token'])->postJson('/api/rooms/'.$a['room_id'].'/actions', $payload)->assertConflict();
        $this->withToken($a['access_token'])->postJson('/api/rooms/'.$a['room_id'].'/actions', $payload)->assertConflict();
        $state = $this->state($a);
        $this->assertCount(7, $state['uno']['hand']);
        $this->assertSame($b['player_id'], $state['uno']['turn_player_id']);
    }

    public function test_manual_playable_draw_keeps_original_deadline_and_timeout_does_not_draw_again(): void
    {
        $this->freezeTime();
        [$a, $b] = $this->start();
        $room = CranialRoom::findOrFail($a['room_id']);
        $state = $room->state;
        $last = array_key_last($state['uno']['draw']);
        $state['uno']['draw'][$last]['color'] = $state['uno']['active_color'];
        $state['uno']['draw'][$last]['value'] = '3';
        $room->update(['state' => $state]);
        $this->travel(9)->seconds();
        $drawn = $this->action($a, 'uno_draw')->assertOk()->json('data');
        $this->assertSame($a['player_id'], $drawn['uno']['turn_player_id']);
        $this->assertSame($state['uno']['turn_ends_at_ms'], $drawn['uno']['turn_ends_at_ms']);
        $this->travel(1)->seconds();
        $expired = $this->state($a);
        $this->assertCount(7, $expired['uno']['hand']);
        $this->assertSame($b['player_id'], $expired['uno']['turn_player_id']);
        $this->assertSame($drawn['uno']['draw_count'], $expired['uno']['draw_count']);
    }

    public function test_play_starts_fresh_ten_seconds_even_when_skip_keeps_same_player(): void
    {
        $this->freezeTime();
        [$a, $b] = $this->start();
        $room = CranialRoom::findOrFail($a['room_id']);
        $state = $room->state;
        $state['uno']['hands'][$a['player_id']][0]['color'] = $state['uno']['active_color'];
        $state['uno']['hands'][$a['player_id']][0]['value'] = 'skip';
        $room->update(['state' => $state]);
        $this->travel(2)->seconds();
        $played = $this->action($a, 'uno_play', ['card_id' => $state['uno']['hands'][$a['player_id']][0]['id']])->assertOk()->json('data');
        $this->assertSame($a['player_id'], $played['uno']['turn_player_id']);
        $this->assertSame(10000, $played['uno']['turn_ends_at_ms'] - $played['server_time_ms']);
        $this->travel(1)->seconds();
        $this->assertCount(5, $this->state($a)['uno']['hand']);
        $this->travel(9)->seconds();
        $expired = $this->state($a);
        $this->assertCount(6, $expired['uno']['hand']);
        $this->assertSame($b['player_id'], $expired['uno']['turn_player_id']);
    }

    public function test_phase_deadline_stops_uno_timeouts_before_scan_and_quiz(): void
    {
        $this->freezeTime();
        [$a, $b] = $this->start();
        $room = CranialRoom::findOrFail($a['room_id']);
        $state = $room->state;
        $state['uno']['draw'][] = array_pop($state['uno']['hands'][$b['player_id']]);
        $room->update(['state' => $state]);
        $this->travel(69)->seconds();
        $this->assertSame('card_play', $this->state($a)['phase']);
        $this->travel(1)->seconds();
        $state = $this->state($a);
        $this->assertSame('await_scan', $state['phase']);
        $this->assertSame([9, 8], array_column($state['players'], 'remaining_cards'));
        $this->assertSame(0, $state['uno']['turn_ends_at_ms']);
        $this->travel(30)->seconds();
        $this->assertSame($state['version'], $this->state($a)['version']);
        $this->assertSame([9, 8], array_column($this->state($a)['players'], 'remaining_cards'));
    }

    public function test_turn_timeout_also_runs_during_tie_extension(): void
    {
        $this->freezeTime();
        [$a, $b] = $this->start();
        $room = CranialRoom::findOrFail($a['room_id']);
        $state = $room->state;
        $state['phase_ends_at_ms'] = now()->getTimestampMs() + 1000;
        $room->update(['state' => $state]);
        $this->travel(1)->seconds();
        $extended = $this->state($a);
        $this->assertSame('tie_extension', $extended['phase']);
        $this->assertSame(9000, $extended['uno']['turn_ends_at_ms'] - $extended['server_time_ms']);
        $this->travel(9)->seconds();
        $expired = $this->state($a);
        $this->assertSame('tie_extension', $expired['phase']);
        $this->assertCount(7, $expired['uno']['hand']);
        $this->assertSame($b['player_id'], $expired['uno']['turn_player_id']);
        $this->assertSame($extended['phase_ends_at_ms'], $expired['phase_ends_at_ms']);
    }

    #[TestWith(['5', 0, false])]
    #[TestWith(['skip', 0, false])]
    #[TestWith(['reverse', 1, false])]
    #[TestWith(['draw2', 0, false])]
    #[TestWith(['wild4', 1, false])]
    #[TestWith(['5', 1, true])]
    public function test_last_uno_card_immediately_enters_scan_for_empty_hand_winner_without_finishing_match(string $value, int $slot, bool $extension): void
    {
        $this->freezeTime();
        [$a, $b] = $this->start();
        $clients = [$a, $b];
        $winner = $clients[$slot];
        $other = $clients[1 - $slot];
        $room = CranialRoom::findOrFail($a['room_id']);
        $state = $room->state;
        $hand = $state['uno']['hands'][$winner['player_id']];
        $card = array_shift($hand);
        $state['uno']['draw'] = array_merge($state['uno']['draw'], $hand);
        $card['value'] = $value;
        $card['color'] = $value === 'wild4' ? 'wild' : $state['uno']['active_color'];
        $state['uno']['hands'][$winner['player_id']] = [$card];
        $state['players'][$slot]['remaining_cards'] = 1;
        $state['uno']['turn_player_id'] = $winner['player_id'];
        if ($extension) {
            $state['phase'] = 'tie_extension';
            $state['phase_ends_at_ms'] = now()->getTimestampMs() + 15000;
        }
        $room->update(['state' => $state]);
        $payload = $this->payload($winner, 'uno_play', array_filter([
            'card_id' => $card['id'], 'chosen_color' => $value === 'wild4' ? 'blue' : null,
        ]));
        $url = '/api/rooms/'.$a['room_id'].'/actions';
        $done = $this->withToken($winner['access_token'])->postJson($url, $payload)->assertOk()->json('data');
        $this->assertSame('await_scan', $done['phase']);
        $this->assertSame(0, $done['phase_ends_at_ms']);
        $this->assertSame(0, $done['uno']['turn_ends_at_ms']);
        $this->assertSame($winner['player_id'], $done['active_player_id']);
        $this->assertSame(0, $done['players'][$slot]['remaining_cards']);
        $this->assertSame(0, $done['questions_completed']);
        $this->assertSame(0, $done['scan_sessions_completed']);
        $this->assertNull($done['result_id']);
        $this->assertNull($done['question']);
        $this->assertSame([], $done['uno']['playable_card_ids']);
        $this->assertFalse($done['uno']['can_draw']);
        $this->withToken($winner['access_token'])->postJson($url, $payload)->assertOk();
        $this->assertSame($done['version'], $this->state($winner)['version']);
        $this->assertSame($done['version'], $this->state($other)['version']);
        $this->action($other, 'uno_draw')->assertUnprocessable();
        $this->action($other, 'scan', ['marker_id' => 'CN XII'])->assertUnprocessable();
        $stored = CranialRoom::findOrFail($a['room_id'])->state;
        $this->assertSame($winner['player_id'], $stored['session_primary_player_id']);
        $this->assertCount(108, array_merge($stored['uno']['draw'], $stored['uno']['discard'], ...array_values($stored['uno']['hands'])));

        $this->seedCards('CN XII', 'Hypoglossal', 2);
        $this->action($winner, 'scan', ['marker_id' => 'CN XII'])->assertOk()
            ->assertJsonPath('data.phase', 'answer_primary')->assertJsonPath('data.active_player_id', $winner['player_id']);
        $this->action($other, 'answer', ['option_id' => 'B'])->assertUnprocessable();
        $this->action($winner, 'pass')->assertOk()->assertJsonPath('data.questions_completed', 1);
        $this->action($winner, 'next_round')->assertOk()->assertJsonPath('data.active_player_id', $winner['player_id']);
        $this->action($winner, 'pass')->assertOk()->assertJsonPath('data.questions_completed', 2);
        $next = $this->action($winner, 'next_round')->assertOk()->json('data');
        $this->assertSame('card_play', $next['phase']);
        $this->assertSame([6, 6], array_column($next['players'], 'remaining_cards'));
        $this->assertSame(10000, $next['uno']['turn_ends_at_ms'] - $next['server_time_ms']);
        $this->assertDatabaseCount('cranial_match_results', 0);
    }

    public function test_existing_empty_hand_is_detected_by_poll_without_auto_drawing_or_waiting_for_phase_deadline(): void
    {
        $this->freezeTime();
        [$a] = $this->start();
        $this->counts($a, 0, 6);
        $first = $this->state($a);
        $this->assertSame('await_scan', $first['phase']);
        $this->assertSame($a['player_id'], $first['active_player_id']);
        $this->travel(10)->seconds();
        $later = $this->state($a);
        $this->assertSame($first['version'], $later['version']);
        $this->assertSame([0, 6], array_column($later['players'], 'remaining_cards'));
    }

    public function test_both_empty_hands_do_not_choose_an_arbitrary_quiz_winner(): void
    {
        [$a] = $this->start();
        $this->counts($a, 0, 0);
        $state = $this->state($a);
        $this->assertSame('rules_pending', $state['phase']);
        $this->assertNull($state['active_player_id']);
        $this->assertNull($state['result_id']);
    }

    private function legacyAnswers(array $client): void
    {
        $room = CranialRoom::findOrFail($client['room_id']);
        $state = $room->state;
        unset($state['answer_policy']);
        $room->update(['state' => $state]);
    }

    #[TestWith(['wrong'])]
    #[TestWith(['pass'])]
    #[TestWith(['timeout'])]
    public function test_only_scan_winner_answers_and_failure_never_passes_question_to_waiting_player(string $failure): void
    {
        $this->freezeTime();
        [$a, $b] = $this->scanned();
        $before = $this->state($b);
        $this->assertSame('least_cards_only', $before['answer_policy']);
        $this->assertSame(40000, $before['phase_ends_at_ms'] - $before['server_time_ms']);
        $this->action($b, 'answer', ['option_id' => 'B'])->assertUnprocessable();
        $this->action($b, 'pass')->assertUnprocessable();
        $this->assertSame($before['version'], $this->state($a)['version']);
        $this->assertSame($before['phase_ends_at_ms'], $this->state($b)['phase_ends_at_ms']);
        if ($failure === 'timeout') {
            $this->travel(39)->seconds();
            $this->assertSame('answer_primary', $this->state($a)['phase']);
            $lateAnswer = $this->payload($a, 'answer', ['option_id' => 'B']);
            $this->travel(1)->seconds();
            $this->withToken($a['access_token'])->postJson('/api/rooms/'.$a['room_id'].'/actions', $lateAnswer)->assertConflict();
            $done = $this->state($b);
        } else {
            $done = $this->action($a, $failure === 'pass' ? 'pass' : 'answer', ['option_id' => 'A'])->assertOk()->json('data');
        }
        $this->assertSame('round_result', $done['phase']);
        $this->assertSame(1, $done['questions_completed']);
        $this->assertNull($done['active_player_id']);
        $this->assertSame([0, 0], array_column($done['players'], 'score'));
        $this->assertTrue($this->state($a)['can_continue_round']);
        $this->assertFalse($this->state($b)['can_continue_round']);
        $q2 = $this->action($a, 'next_round')->assertOk()->json('data');
        $this->assertSame('answer_primary', $q2['phase']);
        $this->assertSame($a['player_id'], $q2['active_player_id']);
        $this->assertSame(40000, $q2['phase_ends_at_ms'] - $q2['server_time_ms']);
        $this->action($b, 'answer', ['option_id' => 'B'])->assertUnprocessable();
        $this->action($a, 'answer', ['option_id' => 'B'])->assertOk()->assertJsonPath('data.questions_completed', 2);
        $this->assertSame([25, 0], array_column($this->state($b)['players'], 'score'));
    }

    private function seedCards(string $marker, string $name, int $count = 2, int $points = 25): array
    {
        $created = [];
        for ($i = 1; $i <= $count; $i++) {
            $created[] = Card::query()->create([
                'kode_saraf' => $marker,
                'nama_saraf' => $name,
                'pertanyaan' => "Pertanyaan uji {$marker} #{$i}, bukan konten medis.",
                'pilihan_a' => "Salah {$i}",
                'pilihan_b' => "Benar {$i}",
                'pilihan_c' => null,
                'pilihan_d' => null,
                'jawaban_benar' => "Benar {$i}",
                'poin' => $points,
            ]);
        }

        return $created;
    }

    private function question(): void
    {
        $this->seedCards('CN XII', 'Hypoglossal', 2);
    }

    private function scanned(?int $limit = null): array
    {
        $this->freezeTime();
        $this->question();
        [$a, $b] = $this->start(limit: $limit);
        $this->counts($a, 5, 6);
        $this->travel(71)->seconds();
        $this->action($a, 'scan', ['marker_id' => 'CN XII'])->assertOk();

        return [$a, $b];
    }

    public function test_public_create_and_join_return_member_tokens_without_exposing_token_hash(): void
    {
        [$a, $b] = $this->pair();

        $this->assertNotSame($a['player_id'], $b['player_id']);
        $this->assertSame(64, strlen($a['access_token']));
        $this->assertSame($a['room_id'], $b['room_id']);
        $this->assertCount(2, $b['state']['players']);
        $this->assertStringNotContainsString('token_hash', json_encode($b['state']));
        $this->assertDatabaseCount('cranial_room_members', 2);
    }

    public function test_join_rejects_third_player_wrong_code_and_guest_mode_override(): void
    {
        [$a] = $this->pair();

        $this->postJson('/api/rooms/join', ['name' => 'Third', 'code' => $a['state']['code']])->assertConflict();
        $this->postJson('/api/rooms/join', ['name' => 'Third', 'code' => '------'])->assertUnprocessable();
        $this->postJson('/api/rooms/join', ['name' => 'Third', 'code' => $a['state']['code'], 'total_cards' => 12])->assertUnprocessable();
        $this->assertDatabaseCount('cranial_room_members', 2);
    }

    public function test_missing_and_foreign_tokens_do_not_return_room_state(): void
    {
        [$a] = $this->pair();
        [$other] = $this->pair();
        $url = '/api/rooms/'.$a['room_id'].'/state';

        $this->withHeader('Authorization', '')->getJson($url)->assertUnauthorized();
        $this->withToken(str_repeat('f', 64))->getJson($url)->assertUnauthorized();
        $this->withToken($other['access_token'])->getJson($url)->assertForbidden()->assertJsonMissingPath('data');
    }

    public function test_start_requires_readiness_host_and_rejects_conflicting_policy_override(): void
    {
        [$a, $b] = $this->pair();
        $this->action($a, 'start')->assertUnprocessable();
        $this->action($a, 'ready')->assertOk();
        $this->action($b, 'ready')->assertOk();
        $this->action($b, 'start')->assertUnprocessable();
        $this->action($a, 'start', ['question_limit' => 2])->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->assertSame('lobby', $this->state($a)['phase']);

        $started = $this->action($a, 'start', ['question_limit' => 0])->assertOk()->json('data');
        $this->assertSame('scan_packages_v1', $started['match_policy']);
        $this->assertSame(5, $started['scan_session_limit']);
        $this->assertSame(2, $started['questions_per_scan']);
        $this->assertSame(10, $started['question_limit']);
        $this->assertSame(0, $started['scan_sessions_completed']);
        $this->assertSame(0, $started['question_in_session']);
        $this->assertSame(0, $started['questions_completed']);
    }

    public function test_legacy_start_policy_still_requires_explicit_limit_when_package_policy_disabled(): void
    {
        config(['cranial_game.match_policy' => null, 'cranial_game.question_limit' => null]);
        [$a, $b] = $this->pair();
        $this->action($a, 'ready')->assertOk();
        $this->action($b, 'ready')->assertOk();
        $this->action($a, 'start')->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->assertSame('lobby', $this->state($a)['phase']);
    }

    #[TestWith([6, 95])]
    #[TestWith([12, 83])]
    public function test_start_deals_selected_count_per_player_and_keeps_discard_public(int $count, int $draw): void
    {
        [$a, $b] = $this->start($count);
        $first = $this->state($a);
        $second = $this->state($b);

        $this->assertCount($count, $first['uno']['hand']);
        $this->assertCount($count, $second['uno']['hand']);
        $this->assertSame($draw, $first['uno']['draw_count']);
        $this->assertSame($first['uno']['top_card'], $second['uno']['top_card']);
        $this->assertFalse($first['uno']['top_hidden']);
        $this->assertSame([], array_intersect(array_column($first['uno']['hand'], 'id'), array_column($second['uno']['hand'], 'id')));
        $this->assertArrayNotHasKey('draw', $first['uno']);
        $this->assertArrayNotHasKey('hands', $first['uno']);
    }

    public function test_receipt_retry_precedes_version_validation_and_does_not_draw_twice(): void
    {
        [$a] = $this->start();
        $payload = $this->payload($a, 'uno_draw');
        $url = '/api/rooms/'.$a['room_id'].'/actions';
        $first = $this->withToken($a['access_token'])->postJson($url, $payload)->assertOk()->json('data');

        $this->postJson($url, $payload)->assertOk()->assertJsonPath('data.version', $first['version'])->assertJsonCount(7, 'data.uno.hand');
        $this->postJson($url, array_merge($payload, ['type' => 'uno_pass']))->assertConflict();
        $this->assertCount(7, $this->state($a)['uno']['hand']);
    }

    public function test_stale_or_illegal_commands_do_not_mutate_accepted_state(): void
    {
        [$a, $b] = $this->start();
        $stale = $this->payload($a, 'uno_draw');
        $this->action($b, 'uno_draw')->assertUnprocessable();
        $this->action($a, 'uno_play', ['card_id' => 'opponents-card'])->assertUnprocessable();
        $this->action($a, 'card_count', ['card_count' => 0])->assertUnprocessable();
        $this->action($a, 'uno_draw')->assertOk();

        $this->withToken($a['access_token'])->postJson('/api/rooms/'.$a['room_id'].'/actions', $stale)->assertConflict();
        $this->assertCount(7, $this->state($a)['uno']['hand']);
    }

    public function test_tie_deadline_extends_repeatedly_and_late_poll_does_not_reset_clock(): void
    {
        $this->freezeTime();
        [$a] = $this->start();
        $this->counts($a, 6, 6);
        $this->travel(71)->seconds();
        $first = $this->state($a);
        $this->assertSame('tie_extension', $first['phase']);
        $this->assertSame(14000, $first['phase_ends_at_ms'] - $first['server_time_ms']);

        $this->travel(3600)->seconds();
        $later = $this->state($a);
        $this->assertSame('tie_extension', $later['phase']);
        $this->assertGreaterThan($first['version'], $later['version']);
        $this->assertSame(14000, $later['phase_ends_at_ms'] - $later['server_time_ms']);
    }

    public function test_least_cards_scans_and_missing_or_wrong_marker_never_fabricates_question(): void
    {
        $this->freezeTime();
        [$a, $b] = $this->start();
        $this->counts($a, 5, 6);
        $this->travel(71)->seconds();
        $this->assertSame($a['player_id'], $this->state($a)['active_player_id']);

        $this->action($b, 'scan', ['marker_id' => 'CN XII'])->assertUnprocessable();
        $this->action($a, 'scan', ['marker_id' => 'demo-optic'])->assertUnprocessable();
        $this->action($a, 'scan', ['marker_id' => 'CN XII'])->assertUnprocessable();
        $this->assertNull($this->state($a)['question']);
        $this->assertFalse($this->state($a)['uno']['can_draw']);
    }

    public function test_answer_text_is_graded_by_server_and_steal_preserves_question(): void
    {
        [$a, $b] = $this->scanned();
        $this->legacyAnswers($a);
        $before = $this->state($a)['question'];
        $this->assertCount(2, $before['options']);
        $this->assertArrayNotHasKey('jawaban_benar', $before);
        $this->assertArrayNotHasKey('correct_option', $before);

        $this->action($a, 'answer', ['option_id' => 'A'])->assertOk()->assertJsonPath('data.phase', 'answer_steal');
        $steal = $this->state($b);
        $this->assertSame($before, $steal['question']);
        $this->assertSame(60000, $steal['phase_ends_at_ms'] - $steal['server_time_ms']);
        $payload = $this->payload($b, 'answer', ['option_id' => 'B', 'score' => 999999]);
        $url = '/api/rooms/'.$b['room_id'].'/actions';
        $response = $this->withToken($b['access_token'])->postJson($url, $payload)->assertOk();
        $this->assertSame(25, $response->json('data.players.1.score'));
        $this->postJson($url, $payload)->assertOk();
        $this->assertSame(25, $this->state($b)['players'][1]['score']);
    }

    public function test_deadlines_reject_late_answer_and_finish_question_after_both_timeouts(): void
    {
        [$a, $b] = $this->scanned();
        $this->legacyAnswers($a);
        $late = $this->payload($a, 'answer', ['option_id' => 'B']);
        $this->travel(41)->seconds();

        $this->withToken($a['access_token'])->postJson('/api/rooms/'.$a['room_id'].'/actions', $late)->assertConflict();
        $state = $this->state($b);
        $this->assertSame('answer_steal', $state['phase']);
        $this->assertSame(59000, $state['phase_ends_at_ms'] - $state['server_time_ms']);
        $this->travel(60)->seconds();
        $this->assertSame('round_result', $this->state($a)['phase']);
        $this->assertSame([0, 0], array_column($this->state($a)['players'], 'score'));
    }

    public function test_result_is_persisted_once_and_rematch_retains_monotonic_version(): void
    {
        config(['cranial_game.match_policy' => null]);
        [$a, $b] = $this->scanned(limit: 1);
        $this->action($a, 'answer', ['option_id' => 'B'])->assertOk();
        $this->action($b, 'next_round')->assertUnprocessable();
        $payload = $this->payload($a, 'next_round');
        $url = '/api/rooms/'.$a['room_id'].'/actions';
        $finished = $this->withToken($a['access_token'])->postJson($url, $payload)->assertOk()->json('data');

        $this->assertSame('finished', $finished['phase']);
        $this->assertSame($a['player_id'], $finished['winner_player_id']);
        $this->assertNotNull($finished['result_id']);
        $this->postJson($url, $payload)->assertOk();
        $this->assertDatabaseCount('cranial_match_results', 1);
        $this->assertDatabaseCount('leaderboards', 0);
        $rematch = $this->action($a, 'rematch')->assertOk()->json('data');
        $this->assertSame('lobby', $rematch['phase']);
        $this->assertGreaterThan($finished['version'], $rematch['version']);
        $this->assertSame([false, false], array_column($rematch['players'], 'ready'));
        $this->assertSame([0, 0], array_column($rematch['players'], 'score'));
    }

    public function test_scan_rejects_fewer_than_two_valid_unused_questions_without_partial_mutation(): void
    {
        $this->freezeTime();
        $this->seedCards('CN XII', 'Hypoglossal', 1);
        Card::query()->create([
            'kode_saraf' => 'CN XII',
            'nama_saraf' => 'Optic',
            'pertanyaan' => 'Invalid mismatched card',
            'pilihan_a' => 'A',
            'pilihan_b' => 'B',
            'jawaban_benar' => 'A',
            'poin' => 10,
        ]);
        [$a] = $this->start();
        $this->counts($a, 5, 6);
        $this->travel(71)->seconds();

        $before = $this->state($a);
        $this->assertSame('await_scan', $before['phase']);
        $this->action($a, 'scan', ['marker_id' => 'CN XII'])->assertUnprocessable()->assertJsonValidationErrors('marker_id');

        $after = $this->state($a);
        $this->assertSame('await_scan', $after['phase']);
        $this->assertSame($before['version'], $after['version']);
        $this->assertSame(0, $after['scan_sessions_completed']);
        $this->assertSame(0, $after['question_in_session']);
        $this->assertSame(0, $after['questions_completed']);
        $this->assertNull($after['question']);
        $room = CranialRoom::query()->findOrFail($a['room_id']);
        $this->assertSame([], $room->state['used_questions']);
        $this->assertSame([], $room->state['session_questions']);
    }

    #[TestWith([6])]
    #[TestWith([12])]
    public function test_full_five_scan_two_question_match_and_rematch_flow(int $cards): void
    {
        $this->freezeTime();
        $nerves = [
            ['CN I', 'Olfactory'],
            ['CN II', 'Optic'],
            ['CN III', 'Oculomotor'],
            ['CN IV', 'Trochlear'],
            ['CN V', 'Trigeminal'],
        ];
        foreach ($nerves as [$code, $name]) {
            $this->seedCards($code, $name, 2, 10);
        }

        [$a, $b] = $this->start($cards);
        $seenInstances = [];
        $seenRounds = [];

        foreach ($nerves as $sessionIndex => [$code]) {
            $expectedSession = $sessionIndex + 1;
            $state = $this->state($a);
            $this->assertSame('card_play', $state['phase']);
            $this->assertNotContains($state['round_id'], $seenRounds);
            $seenRounds[] = $state['round_id'];

            // Alternate which player wins the scan right across sessions.
            $firstCount = $sessionIndex % 2 === 0 ? 4 : 6;
            $secondCount = $sessionIndex % 2 === 0 ? 6 : 4;
            $primary = $sessionIndex % 2 === 0 ? $a : $b;
            $opponent = $sessionIndex % 2 === 0 ? $b : $a;
            $this->counts($a, $firstCount, $secondCount);
            $this->travel(71)->seconds();

            $scanPayload = $this->payload($primary, 'scan', ['marker_id' => $code]);
            $scanUrl = '/api/rooms/'.$primary['room_id'].'/actions';
            $q1 = $this->withToken($primary['access_token'])->postJson($scanUrl, $scanPayload)->assertOk()->json('data');
            // Duplicate scan retry must be idempotent and never consume a second package.
            $this->withToken($primary['access_token'])->postJson($scanUrl, $scanPayload)->assertOk();

            $this->assertSame('answer_primary', $q1['phase']);
            $this->assertSame($expectedSession, $q1['scan_sessions_completed']);
            $this->assertSame(1, $q1['question_in_session']);
            $this->assertSame($primary['player_id'], $q1['active_player_id']);
            $this->assertSame($code, $q1['question']['marker_id']);
            $this->assertArrayNotHasKey('session_questions', $q1);
            $this->assertArrayNotHasKey('session_primary_player_id', $q1);
            $this->assertArrayNotHasKey('correct_option', $q1);
            $this->assertNotContains($q1['question']['instance_id'], $seenInstances);
            $seenInstances[] = $q1['question']['instance_id'];

            // Delete cards in DB after session 1 scan to prove snapshot copy protects Q2.
            if ($sessionIndex === 0) {
                Card::query()->where('kode_saraf', $code)->delete();
            }

            $this->assertSame('least_cards_only', $q1['answer_policy']);
            $this->action($opponent, 'answer', ['option_id' => 'B'])->assertUnprocessable();
            // Wrong answer resolves Q1 immediately; the opponent never gets a steal.
            $q1Done = $this->action($primary, 'answer', ['option_id' => 'A'])->assertOk()->json('data');
            $this->assertSame('round_result', $q1Done['phase']);
            $this->assertSame(($sessionIndex * 2) + 1, $q1Done['questions_completed']);
            $this->assertSame(1, $q1Done['question_in_session']);

            // The answerer advances even when they are not the host.
            $this->assertTrue($q1Done['can_continue_round']);
            $this->assertFalse($this->state($opponent)['can_continue_round']);
            $this->action($opponent, 'next_round')->assertUnprocessable();
            $this->assertSame($q1Done['version'], $this->state($primary)['version']);
            $q2 = $this->action($primary, 'next_round')->assertOk()->json('data');
            $this->assertSame('answer_primary', $q2['phase']);
            $this->assertSame($q1['round_id'], $q2['round_id']);
            $this->assertSame($expectedSession, $q2['scan_sessions_completed']);
            $this->assertSame(2, $q2['question_in_session']);
            $this->assertSame($primary['player_id'], $q2['active_player_id']);
            $this->assertSame($code, $q2['question']['marker_id']);
            $this->assertNotContains($q2['question']['instance_id'], $seenInstances);
            $seenInstances[] = $q2['question']['instance_id'];

            // Answer Q2 correctly by primary (or primary passes on session 2).
            if ($sessionIndex === 1) {
                $q2Done = $this->action($primary, 'pass')->assertOk()->json('data');
            } else {
                $q2Done = $this->action($primary, 'answer', ['option_id' => 'B'])->assertOk()->json('data');
            }

            $this->assertSame(($sessionIndex + 1) * 2, $q2Done['questions_completed']);
            if ($expectedSession < 5) {
                $this->assertSame('round_result', $q2Done['phase']);
                $this->assertTrue($q2Done['can_continue_round']);
                $this->action($opponent, 'next_round')->assertUnprocessable();
                $nextSession = $this->action($primary, 'next_round')->assertOk()->json('data');
                $this->assertSame('card_play', $nextSession['phase']);
                $this->assertNotSame($q1['round_id'], $nextSession['round_id']);
                $this->assertSame(0, $nextSession['question_in_session']);
            } else {
                // Q10 finishes immediately without requiring another click.
                $this->assertSame('finished', $q2Done['phase']);
                $this->assertFalse($q2Done['can_continue_round']);
                $this->assertNotNull($q2Done['result_id']);
                $this->assertSame(5, $q2Done['scan_sessions_completed']);
                $this->assertSame(10, $q2Done['questions_completed']);
            }
        }

        $this->assertCount(5, $seenRounds);
        $this->assertCount(10, $seenInstances);
        $this->assertDatabaseCount('cranial_match_results', 1);
        $this->assertDatabaseCount('leaderboards', 0);

        $finishedVersion = $this->state($a)['version'];
        $rematch = $this->action($a, 'rematch')->assertOk()->json('data');
        $this->assertSame('lobby', $rematch['phase']);
        $this->assertGreaterThan($finishedVersion, $rematch['version']);
        $this->assertSame(0, $rematch['scan_sessions_completed']);
        $this->assertSame(0, $rematch['question_in_session']);
        $this->assertSame(0, $rematch['questions_completed']);
        $this->assertSame([0, 0], array_column($rematch['players'], 'score'));
        $this->assertDatabaseCount('cranial_match_results', 1);
    }

    public function test_question_ten_timeout_on_get_tick_persists_single_result_atomically(): void
    {
        $this->freezeTime();
        $this->seedCards('CN XII', 'Hypoglossal', 2, 10);
        [$a, $b] = $this->start();

        // Jump room state to session 5, question 1 ready to advance after Q9 resolved.
        $room = CranialRoom::query()->findOrFail($a['room_id']);
        $state = $room->state;
        $state['phase'] = 'round_result';
        $state['phase_ends_at_ms'] = 0;
        $state['round_id'] = (string) Str::uuid();
        $state['scan_sessions_completed'] = 5;
        $state['question_in_session'] = 1;
        $state['questions_completed'] = 9;
        $state['session_primary_player_id'] = $a['player_id'];
        $state['session_marker_id'] = 'CN XII';
        $state['session_resolved_instances'] = ['resolved-q9'];
        $state['session_questions'] = [
            [
                'question' => [
                    'id' => (string) Str::uuid(),
                    'instance_id' => 'resolved-q9',
                    'marker_id' => 'CN XII',
                    'model_id' => 'cranial-brain-local',
                    'prompt' => 'Q9',
                    'points' => 10,
                    'options' => [['id' => 'A', 'text' => 'Salah'], ['id' => 'B', 'text' => 'Benar']],
                ],
                'correct_option' => 'B',
            ],
            [
                'question' => [
                    'id' => (string) Str::uuid(),
                    'instance_id' => 'timeout-q10',
                    'marker_id' => 'CN XII',
                    'model_id' => 'cranial-brain-local',
                    'prompt' => 'Q10',
                    'points' => 10,
                    'options' => [['id' => 'A', 'text' => 'Salah'], ['id' => 'B', 'text' => 'Benar']],
                ],
                'correct_option' => 'B',
            ],
        ];
        $room->update(['state' => $state]);

        $this->action($a, 'next_round')->assertOk()->assertJsonPath('data.question_in_session', 2);
        $this->travel(40)->seconds();

        $finishedA = $this->state($a);
        $finishedB = $this->state($b);
        $this->assertSame('finished', $finishedA['phase']);
        $this->assertSame(10, $finishedA['questions_completed']);
        $this->assertNotNull($finishedA['result_id']);
        $this->assertSame($finishedA['result_id'], $finishedB['result_id']);
        $this->assertNull($finishedA['winner_player_id']);
        $this->assertDatabaseCount('cranial_match_results', 1);
    }

    public function test_leave_cancels_without_awarding_unconfirmed_forfeit(): void
    {
        [$a, $b] = $this->start();

        $this->action($a, 'leave')->assertOk()->assertJsonPath('data.phase', 'cancelled');
        $state = $this->state($b);
        $this->assertNull($state['winner_player_id']);
        $this->assertNull($state['result_id']);
        $this->assertDatabaseCount('cranial_match_results', 0);
    }

    public function test_polling_budget_does_not_block_new_room_entry_on_shared_wifi(): void
    {
        $this->freezeTime();
        [$a] = $this->pair();
        for ($poll = 0; $poll < 35; $poll++) {
            $this->state($a);
        }

        $this->postJson('/api/rooms', ['name' => 'Another', 'total_cards' => 6])->assertCreated();
        $this->assertDatabaseCount('cranial_rooms', 2);
    }

    public function test_room_error_responses_include_no_store_cache_control(): void
    {
        [$a] = $this->start();
        [$other] = $this->pair();
        $url = '/api/rooms/'.$a['room_id'].'/actions';

        // 401 and 403 via HTTP exception handler
        $this->withHeader('Authorization', '')->getJson('/api/rooms/'.$a['room_id'].'/state')
            ->assertUnauthorized()
            ->assertHeaderContains('Cache-Control', 'no-store');
        $this->withToken($other['access_token'])->getJson('/api/rooms/'.$a['room_id'].'/state')
            ->assertForbidden()
            ->assertHeaderContains('Cache-Control', 'no-store');

        // 422 via FormRequest validation
        $this->withToken($a['access_token'])->postJson($url, ['type' => 'invalid'])
            ->assertUnprocessable()
            ->assertHeaderContains('Cache-Control', 'no-store');

        // 422 via domain/service validation
        $this->action($a, 'scan', ['marker_id' => 'CN XII'])
            ->assertUnprocessable()
            ->assertHeaderContains('Cache-Control', 'no-store');

        // 409 via stale version
        $stale = $this->payload($a, 'uno_draw');
        $validDraw = $this->payload($a, 'uno_draw');
        $this->withToken($a['access_token'])->postJson($url, $validDraw)->assertOk();
        $this->withToken($a['access_token'])->postJson($url, $stale)
            ->assertConflict()
            ->assertHeaderContains('Cache-Control', 'no-store');

        // 409 via receipt payload mismatch (reusing accepted action_id with different type)
        $this->withToken($a['access_token'])->postJson($url, array_merge($validDraw, ['type' => 'uno_pass']))
            ->assertConflict()
            ->assertHeaderContains('Cache-Control', 'no-store');
    }

    public function test_leave_is_idempotent_on_cancelled_and_finished_rooms_without_changing_result(): void
    {
        // Cancelled room: second leave does not bump version or assign winner.
        [$a, $b] = $this->start();
        $cancelled = $this->action($a, 'leave')->assertOk()->json('data');
        $this->assertSame('cancelled', $cancelled['phase']);
        $repeatedCancelled = $this->action($b, 'leave')->assertOk()->json('data');
        $this->assertSame('cancelled', $repeatedCancelled['phase']);
        $this->assertSame($cancelled['version'], $repeatedCancelled['version']);
        $this->assertNull($repeatedCancelled['winner_player_id']);
        $this->assertNull($repeatedCancelled['result_id']);

        // Finished room: leave never modifies result, winner, phase, or version.
        [$c, $d] = $this->pair();
        $room = CranialRoom::query()->findOrFail($c['room_id']);
        $state = $room->state;
        $state['phase'] = 'finished';
        $state['version'] = 42;
        $state['round_id'] = null;
        $state['winner_player_id'] = $c['player_id'];
        $state['result_id'] = 'RESULT-LOCKED-1';
        $room->update(['state' => $state]);

        $afterLeave = $this->action($d, 'leave')->assertOk()->json('data');
        $this->assertSame('finished', $afterLeave['phase']);
        $this->assertSame(42, $afterLeave['version']);
        $this->assertSame($c['player_id'], $afterLeave['winner_player_id']);
        $this->assertSame('RESULT-LOCKED-1', $afterLeave['result_id']);
    }

    public function test_receipt_fingerprint_normalizes_equivalent_optional_fields_and_rejects_changes(): void
    {
        [$a, $b] = $this->pair();
        $this->action($a, 'ready')->assertOk();
        $this->action($b, 'ready')->assertOk();
        $state = $this->state($a);
        $url = '/api/rooms/'.$a['room_id'].'/actions';

        $canonical = [
            'action_id' => 'start-norm-1',
            'type' => 'start',
            'expected_version' => $state['version'],
            'round_id' => null,
            'total_cards' => 6,
            'question_limit' => 0,
            'marker_id' => null,
            'option_id' => null,
        ];
        $first = $this->withToken($a['access_token'])->postJson($url, $canonical)->assertOk()->json('data');

        // Same semantic payload with omitted nullable keys and omitted zero question_limit replays identically.
        $equivalent = [
            'type' => 'start',
            'expected_version' => (string) $state['version'],
            'total_cards' => 6,
            'action_id' => 'start-norm-1',
        ];
        $this->withToken($a['access_token'])->postJson($url, $equivalent)
            ->assertOk()
            ->assertJsonPath('data.version', $first['version'])
            ->assertHeaderContains('Cache-Control', 'no-store');

        // Semantically different payload with same action_id must be rejected 409 no-store.
        $differentCards = array_merge($equivalent, ['total_cards' => 12]);
        $this->withToken($a['access_token'])->postJson($url, $differentCards)
            ->assertConflict()
            ->assertHeaderContains('Cache-Control', 'no-store');

        $differentLimit = array_merge($equivalent, ['question_limit' => 2]);
        $this->withToken($a['access_token'])->postJson($url, $differentLimit)
            ->assertConflict()
            ->assertHeaderContains('Cache-Control', 'no-store');
    }
}
