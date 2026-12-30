<?php

namespace Tests\Feature;

use App\Models\CranialMatchResult;
use App\Models\CranialRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminMatchHistoryTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PLAYER_ONE = '30000000-0000-4000-8000-000000000001';

    private const PLAYER_TWO = '30000000-0000-4000-8000-000000000002';

    private function admin(): User
    {
        config(['cranial_game.admin_emails' => ['a3-admin@cranial.test']]);

        return User::factory()->create(['email' => 'a3-admin@cranial.test']);
    }

    private function room(): CranialRoom
    {
        return CranialRoom::query()->create([
            'id' => '10000000-0000-4000-8000-000000000001',
            'code' => 'ADMAA1',
            'state' => ['total_cards' => 12, 'private' => 'ROOM_PRIVATE_SENTINEL'],
        ]);
    }

    private function makeMatchResult(CranialRoom $room, int $index, array $scores, ?string $winner = self::PLAYER_TWO): CranialMatchResult
    {
        return CranialMatchResult::query()->create([
            'id' => sprintf('20000000-0000-4000-8000-%012d', $index),
            'cranial_room_id' => $room->id,
            'match_index' => $index,
            'winner_player_id' => $winner,
            'scores' => $scores,
        ]);
    }

    public function test_admin_sees_an_honest_empty_history_instead_of_dummy_matches(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'web')->get(route('admin'));

        $response->assertOk()
            ->assertSeeText('Belum ada hasil pertandingan tersimpan.')
            ->assertSeeText('Riwayat hanya-baca')
            ->assertViewHas('matches', fn ($matches): bool => $matches->total() === 0)
            ->assertDontSee('addMatchForm', false)
            ->assertDontSee('matchesData', false);
        $this->assertDatabaseCount('cranial_match_results', 0);
    }

    public function test_history_escapes_names_supports_uuid_details_and_does_not_expose_or_modify_private_state(): void
    {
        $this->travelTo(Carbon::parse('2026-12-29 08:00:00', 'UTC'));
        $admin = $this->admin();
        $room = $this->room();
        $name = "O'Reilly </script><b>Alpha</b>";
        $scores = [
            ['id' => self::PLAYER_ONE, 'name' => $name, 'score' => 20, 'token_hash' => 'TOKEN_PRIVATE_SENTINEL'],
            ['id' => self::PLAYER_TWO, 'name' => 'Beta & Teman', 'score' => 30, 'jawaban_benar' => 'KEY_PRIVATE_SENTINEL'],
        ];
        $result = $this->makeMatchResult($room, 1, $scores);

        $response = $this->actingAs($admin, 'web')->get(route('admin'));

        $response->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertHeaderContains('Cache-Control', 'private')
            ->assertSee($name)
            ->assertDontSee($name, false)
            ->assertSee('Beta & Teman')
            ->assertSee('data-match-template="match-detail-'.$result->id.'"', false)
            ->assertSee('29 Dec 2026 08:00 UTC')
            ->assertDontSee('onclick=', false)
            ->assertDontSee('deleteMatch', false)
            ->assertDontSee('TOKEN_PRIVATE_SENTINEL', false)
            ->assertDontSee('KEY_PRIVATE_SENTINEL', false)
            ->assertDontSee('ROOM_PRIVATE_SENTINEL', false)
            ->assertViewHas('matches', function ($matches) use ($name): bool {
                $match = $matches->first();

                return array_keys($match) === ['id', 'match_index', 'recorded_at', 'duration', 'players']
                    && $match['duration'] === null
                    && $match['players'][0] === ['name' => $name, 'score' => 20, 'outcome' => 'Kalah', 'scan_markers' => null]
                    && $match['players'][1] === ['name' => 'Beta & Teman', 'score' => 30, 'outcome' => 'Menang', 'scan_markers' => null];
            });
        $this->assertSame($scores, $result->fresh()->scores);
        $this->assertSame(['total_cards' => 12, 'private' => 'ROOM_PRIVATE_SENTINEL'], $room->fresh()->state);
        $this->assertDatabaseCount('cranial_match_results', 1);
        $this->assertDatabaseCount('leaderboards', 0);
    }

    public function test_match_detail_shows_duration_and_the_scans_of_each_player(): void
    {
        $result = $this->makeMatchResult($this->room(), 1, [
            ['id' => self::PLAYER_ONE, 'name' => 'Alpha', 'score' => 20],
            ['id' => self::PLAYER_TWO, 'name' => 'Beta', 'score' => 30],
        ]);
        $result->update([
            'duration_ms' => 3723500,
            'scanned_materials' => [
                ['player_id' => self::PLAYER_ONE, 'marker_id' => 'CN II'],
                ['player_id' => self::PLAYER_TWO, 'marker_id' => 'CN III'],
                ['player_id' => self::PLAYER_ONE, 'marker_id' => 'CN II'],
            ],
        ]);

        $response = $this->actingAs($this->admin(), 'web')->get(route('admin'))
            ->assertOk()
            ->assertSeeText('01:02:03')
            ->assertSeeText('Materi yang dipindai')
            ->assertSee('CN II &middot; Optic', false)
            ->assertViewHas('matches', function ($matches): bool {
                $players = $matches->first()['players'];

                return $players[0]['scan_markers'] === ['CN II', 'CN II']
                    && $players[1]['scan_markers'] === ['CN III'];
            });

        $document = \Dom\HTMLDocument::createFromString($response->getContent());
        $columns = $document->querySelectorAll('#sesi thead th');
        $this->assertSame(
            ['#', 'Pemain 1 & Skor', 'Pemain 2 & Skor', 'Durasi', 'Detail'],
            array_map(static fn (\Dom\Element $column): string => $column->textContent, iterator_to_array($columns)),
        );
    }

    public function test_only_admin_can_clear_all_public_scores_without_deleting_match_history(): void
    {
        $route = route('admin.leaderboard.clear');
        $room = $this->room();
        $result = $this->makeMatchResult($room, 1, [
            ['id' => self::PLAYER_ONE, 'name' => 'Alpha', 'score' => 20],
            ['id' => self::PLAYER_TWO, 'name' => 'Beta', 'score' => 30],
        ]);
        $result->update(['answer_reviews' => [['question_instance_id' => 'preserved']]]);
        $this->getJson('/api/leaderboard')->assertOk()->assertJsonCount(2, 'data');
        $this->deleteJson($route)->assertUnauthorized();
        $this->actingAs(User::factory()->create(), 'web')->delete($route)->assertForbidden();
        $this->getJson('/api/leaderboard')->assertOk()->assertJsonCount(2, 'data');

        $this->actingAs($this->admin(), 'web')->delete($route)->assertRedirect(route('admin').'#sesi');
        $this->getJson('/api/leaderboard')->assertOk()->assertJsonPath('data', []);
        $this->get(route('admin'))->assertSeeText('Alpha');
        $this->assertDatabaseCount('cranial_match_results', 1);
        $this->assertSame([['question_instance_id' => 'preserved']], $result->fresh()->answer_reviews);

        $this->makeMatchResult($room, 2, [['id' => self::PLAYER_ONE, 'name' => 'New result', 'score' => 10]], self::PLAYER_ONE);
        $this->getJson('/api/leaderboard')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_pemain', 'New result');
    }

    #[TestWith([1, 'Player 21', 'Player 1', 20])]
    #[TestWith([2, 'Player 1', 'Player 21', 1])]
    public function test_history_paginates_with_a_stable_tie_breaker(int $page, string $present, string $absent, int $count): void
    {
        $this->travelTo(Carbon::parse('2026-12-29 08:00:00', 'UTC'));
        $admin = $this->admin();
        $room = $this->room();
        foreach (range(1, 21) as $index) {
            $this->makeMatchResult($room, $index, [
                ['id' => self::PLAYER_ONE, 'name' => 'Player '.$index, 'score' => 20],
                ['id' => self::PLAYER_TWO, 'name' => 'Opponent', 'score' => 30],
            ]);
        }

        $response = $this->actingAs($admin, 'web')->get(route('admin', ['matches_page' => $page]));

        $response->assertOk()
            ->assertSee('data-search="'.$present.' Opponent"', false)
            ->assertDontSee('data-search="'.$absent.' Opponent"', false)
            ->assertViewHas('matches', fn ($matches): bool => $matches->total() === 21 && $matches->count() === $count && $matches->currentPage() === $page);
    }

    public function test_tied_results_and_missing_score_data_are_displayed_without_inventing_values(): void
    {
        $admin = $this->admin();
        $room = $this->room();
        $this->makeMatchResult($room, 1, [
            ['id' => self::PLAYER_ONE, 'name' => 'Alpha', 'score' => 10],
            ['id' => self::PLAYER_TWO, 'name' => 'Beta', 'score' => 10],
        ], null);
        $this->makeMatchResult($room, 2, ['unrecognized' => 'UNEXPECTED_PRIVATE_SENTINEL'], null);

        $response = $this->actingAs($admin, 'web')->get(route('admin'));

        $response->assertOk()
            ->assertSeeText('Seri')
            ->assertSeeText('Belum tercatat')
            ->assertDontSee('UNEXPECTED_PRIVATE_SENTINEL', false)
            ->assertViewHas('matches', function ($matches): bool {
                $byIndex = $matches->getCollection()->keyBy('match_index');

                return $byIndex[1]['players'][0]['outcome'] === 'Seri'
                    && $byIndex[2]['players'][0]['score'] === null
                    && $byIndex[2]['players'][0]['outcome'] === 'Belum tercatat';
            });
    }
}
