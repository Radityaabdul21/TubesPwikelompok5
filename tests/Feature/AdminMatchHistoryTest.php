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

                return array_keys($match) === ['id', 'match_index', 'recorded_at', 'players']
                    && $match['players'][0] === ['name' => $name, 'score' => 20, 'outcome' => 'Kalah']
                    && $match['players'][1] === ['name' => 'Beta & Teman', 'score' => 30, 'outcome' => 'Menang'];
            });
        $this->assertSame($scores, $result->fresh()->scores);
        $this->assertSame(['total_cards' => 12, 'private' => 'ROOM_PRIVATE_SENTINEL'], $room->fresh()->state);
        $this->assertDatabaseCount('cranial_match_results', 1);
        $this->assertDatabaseCount('leaderboards', 0);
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
