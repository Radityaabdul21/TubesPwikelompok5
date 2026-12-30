<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\CranialMatchResult;
use App\Models\CranialRoom;
use App\Models\Leaderboard;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MatchReviewAndLeaderboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function seedBank(): void
    {
        $nerves = [
            'CN I' => 'Olfactory',
            'CN II' => 'Optic',
            'CN III' => 'Oculomotor',
            'CN IV' => 'Trochlear',
            'CN V' => 'Trigeminal',
        ];
        foreach ($nerves as $code => $name) {
            for ($n = 1; $n <= 2; $n++) {
                Card::create([
                    'kode_saraf' => $code,
                    'nama_saraf' => $name,
                    'pertanyaan' => "Pertanyaan {$code} #{$n}?",
                    'pilihan_a' => 'Pilihan Benar',
                    'pilihan_b' => 'Pilihan Salah 1',
                    'pilihan_c' => 'Pilihan Salah 2',
                    'pilihan_d' => 'Pilihan Salah 3',
                    'jawaban_benar' => 'Pilihan Benar',
                    'poin' => $n === 1 ? 10 : 20,
                ]);
            }
        }
    }

    private function startRoom(string $hostName = 'Alpha', string $guestName = 'Beta'): array
    {
        $a = $this->postJson('/api/rooms', ['name' => $hostName, 'total_cards' => 6])->assertCreated()->json('data');
        $b = $this->postJson('/api/rooms/join', ['name' => $guestName, 'code' => $a['state']['code']])->assertOk()->json('data');
        $this->action($a, 'ready')->assertOk();
        $this->action($b, 'ready')->assertOk();
        $this->action($a, 'start', ['total_cards' => 6])->assertOk();

        return [$a, $b];
    }

    private function state(array $client): array
    {
        return $this->withToken($client['access_token'])
            ->getJson('/api/rooms/'.$client['room_id'].'/state')
            ->assertOk()
            ->json('data');
    }

    private function payload(array $client, string $type, array $extra = []): array
    {
        $state = $this->state($client);

        return array_merge([
            'action_id' => (string) Str::uuid(),
            'type' => $type,
            'expected_version' => $state['version'],
            'round_id' => $state['round_id'],
            'question_instance_id' => $state['question']['instance_id'] ?? null,
        ], $extra);
    }

    private function action(array $client, string $type, array $extra = []): TestResponse
    {
        return $this->withToken($client['access_token'])
            ->postJson('/api/rooms/'.$client['room_id'].'/actions', $this->payload($client, $type, $extra));
    }

    private function forceCounts(array $client, int $first, int $second): void
    {
        $room = CranialRoom::query()->findOrFail($client['room_id']);
        $state = $room->state;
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

    public function test_full_match_review_privacy_snapshot_dedup_and_stats(): void
    {
        $this->freezeTime();
        $this->seedBank();
        [$a, $b] = $this->startRoom('Andi', 'Budi');
        $other = $this->postJson('/api/rooms', ['name' => 'Outsider', 'total_cards' => 6])->assertCreated()->json('data');

        // Review cannot be accessed before match finishes (409 + no-store)
        $fakeResult = (string) Str::uuid();
        $this->withToken($a['access_token'])
            ->getJson("/api/rooms/{$a['room_id']}/results/{$fakeResult}/review")
            ->assertStatus(409)
            ->assertHeader('Cache-Control', 'no-store, private');

        // Play 5 sessions x 2 questions:
        // S1 (Andi): Q1 correct (+10), Q2 wrong (0)
        // S2 (Andi): Q1 skipped (0), Q2 timeout (0)
        // S3 (Budi): Q1 correct (+10), Q2 correct (+20)
        // S4 (Budi): Q1 wrong (0), Q2 skipped (0)
        // S5 (Budi): Q1 correct (+10), Q2 timeout via GET /state tick (0)
        $plan = [
            ['marker' => 'CN I', 'winner' => 'a', 'actions' => ['correct', 'wrong']],
            ['marker' => 'CN II', 'winner' => 'a', 'actions' => ['skip', 'timeout']],
            ['marker' => 'CN III', 'winner' => 'b', 'actions' => ['correct', 'correct']],
            ['marker' => 'CN IV', 'winner' => 'b', 'actions' => ['wrong', 'skip']],
            ['marker' => 'CN V', 'winner' => 'b', 'actions' => ['correct', 'timeout']],
        ];

        $firstCard = Card::query()->where('kode_saraf', 'CN I')->orderBy('id')->firstOrFail();

        foreach ($plan as $sessionIdx => $step) {
            if ($step['winner'] === 'a') {
                $this->forceCounts($a, 4, 6);
                $owner = $a;
            } else {
                $this->forceCounts($a, 6, 4);
                $owner = $b;
            }
            $this->travel(70)->seconds();
            $this->assertSame('await_scan', $this->state($a)['phase']);

            // Scan response must NEVER leak answer keys or review history
            $this->action($owner === $a ? $b : $a, 'scan', ['marker_id' => $step['marker']])->assertUnprocessable();
            $payload = $this->payload($owner, 'scan', ['marker_id' => $step['marker']]);
            $scanResp = $this->withToken($owner['access_token'])->postJson("/api/rooms/{$a['room_id']}/actions", $payload)->assertOk();
            $this->withToken($owner['access_token'])->postJson("/api/rooms/{$a['room_id']}/actions", $payload)
                ->assertOk()->assertJsonPath('data.version', $scanResp->json('data.version'));
            $scanJson = $scanResp->getContent();
            $this->assertStringNotContainsString('correct_option', $scanJson);
            $this->assertStringNotContainsString('match_answer_reviews', $scanJson);
            $this->assertStringNotContainsString('match_scanned_materials', $scanJson);

            foreach ($step['actions'] as $qIdx => $outcome) {
                if ($outcome === 'correct') {
                    $payload = $this->payload($owner, 'answer', ['option_id' => 'A']);
                    $resp1 = $this->withToken($owner['access_token'])->postJson("/api/rooms/{$a['room_id']}/actions", $payload)->assertOk();
                    // Retry identical action_id must NOT duplicate review or points
                    $resp2 = $this->withToken($owner['access_token'])->postJson("/api/rooms/{$a['room_id']}/actions", $payload)->assertOk();
                    $this->assertSame($resp1->json('data.version'), $resp2->json('data.version'));
                } elseif ($outcome === 'wrong') {
                    $this->action($owner, 'answer', ['option_id' => 'B'])->assertOk();
                } elseif ($outcome === 'skip') {
                    $this->action($owner, 'pass')->assertOk();
                } else {
                    // Timeout at 40s via GET /state tick
                    $this->travel(39)->seconds();
                    $this->assertSame('answer_primary', $this->state($owner)['phase']);
                    $this->travel(1)->seconds();
                    if ($sessionIdx === 4 && $qIdx === 1) {
                        $this->travel(8)->seconds(); // Late polling must not inflate the final duration.
                    }
                    // Poll both clients to verify no duplicate record
                    $this->state($a);
                    $this->state($b);
                }

                // Edit bank soal after S1 Q1 to prove frozen snapshot is preserved
                if ($sessionIdx === 0 && $qIdx === 0) {
                    $firstCard->update([
                        'pertanyaan' => 'PERTANYAAN SUDAH DIEDIT ADMIN?',
                        'pilihan_a' => 'Opsi Baru A',
                        'pilihan_b' => 'Opsi Baru B',
                        'jawaban_benar' => 'Opsi Baru B',
                        'poin' => 999,
                    ]);
                }

                $isLastQuestion = $sessionIdx === 4 && $qIdx === 1;
                if (! $isLastQuestion) {
                    $this->action($owner, 'next_round')->assertOk();
                }
            }
        }

        $finalA = $this->state($a);
        $finalB = $this->state($b);
        $this->assertSame('finished', $finalA['phase']);
        $resultId = $finalA['result_id'];
        $this->assertNotEmpty($resultId);

        // Per-player summary stats: opponent's questions are NEVER counted for the viewer
        $this->assertSame(['available' => true, 'correct' => 1, 'wrong' => 1, 'skipped' => 1, 'timeout' => 1], $finalA['result_summary']);
        $this->assertSame(['available' => true, 'correct' => 3, 'wrong' => 1, 'skipped' => 1, 'timeout' => 1], $finalB['result_summary']);

        // Scores match exact server calculation
        $this->assertSame(10, $finalA['players'][0]['score']);
        $this->assertSame(40, $finalB['players'][1]['score']);
        $this->assertSame($b['player_id'], $finalA['winner_player_id']);

        // Unauthorized (missing/cleared token) and cross-room review requests are blocked
        $this->withHeaders(['Authorization' => ''])
            ->getJson("/api/rooms/{$a['room_id']}/results/{$resultId}/review")
            ->assertUnauthorized();
        $this->withToken($other['access_token'])
            ->getJson("/api/rooms/{$a['room_id']}/results/{$resultId}/review")
            ->assertForbidden();

        // Player A review contains ONLY Andi's 4 questions with frozen snapshot
        $reviewA = $this->withToken($a['access_token'])
            ->getJson("/api/rooms/{$a['room_id']}/results/{$resultId}/review")
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->json('data');

        $this->assertTrue($reviewA['reviews_available']);
        $this->assertCount(4, $reviewA['items']);
        $this->assertSame(['correct' => 1, 'wrong' => 1, 'skipped' => 1, 'timeout' => 1], $reviewA['summary']);
        $this->assertSame('Pertanyaan CN I #1?', $reviewA['items'][0]['prompt']);
        $this->assertSame(10, $reviewA['items'][0]['points']);
        $this->assertSame('A', $reviewA['items'][0]['correct_option_id']);
        $this->assertSame('A', $reviewA['items'][0]['selected_option_id']);
        $this->assertSame('correct', $reviewA['items'][0]['status']);
        $this->assertSame(10, $reviewA['items'][0]['points_awarded']);
        $this->assertSame('wrong', $reviewA['items'][1]['status']);
        $this->assertSame('B', $reviewA['items'][1]['selected_option_id']);
        $this->assertSame('A', $reviewA['items'][1]['correct_option_id']);
        $this->assertSame('skipped', $reviewA['items'][2]['status']);
        $this->assertNull($reviewA['items'][2]['selected_option_id']);
        $this->assertSame('timeout', $reviewA['items'][3]['status']);
        $this->assertNull($reviewA['items'][3]['selected_option_id']);

        // Player B review contains ONLY Budi's 6 questions (no leak of Andi's items)
        $reviewB = $this->withToken($b['access_token'])
            ->getJson("/api/rooms/{$a['room_id']}/results/{$resultId}/review")
            ->assertOk()
            ->json('data');
        $this->assertCount(6, $reviewB['items']);
        $this->assertSame(['correct' => 3, 'wrong' => 1, 'skipped' => 1, 'timeout' => 1], $reviewB['summary']);
        $idsA = array_column($reviewA['items'], 'question_instance_id');
        $idsB = array_column($reviewB['items'], 'question_instance_id');
        $this->assertSame([], array_intersect($idsA, $idsB));

        // Total stored review records strictly equals 10 (no duplicates)
        $stored = CranialMatchResult::query()->findOrFail($resultId);
        $this->assertCount(10, $stored->answer_reviews);
        $this->assertSame(430000, $stored->duration_ms);
        $this->assertSame([
            ['player_id' => $a['player_id'], 'marker_id' => 'CN I'],
            ['player_id' => $a['player_id'], 'marker_id' => 'CN II'],
            ['player_id' => $b['player_id'], 'marker_id' => 'CN III'],
            ['player_id' => $b['player_id'], 'marker_id' => 'CN IV'],
            ['player_id' => $b['player_id'], 'marker_id' => 'CN V'],
        ], $stored->scanned_materials);

        // Public leaderboard must NOT expose answer keys or internal room IDs
        $lbResp = $this->getJson('/api/leaderboard')->assertOk();
        $lbRaw = $lbResp->getContent();
        $this->assertStringNotContainsString($a['room_id'], $lbRaw);
        $this->assertStringNotContainsString('correct_option', $lbRaw);
        $this->assertStringNotContainsString('answer_reviews', $lbRaw);
        $this->assertStringNotContainsString('scanned_materials', $lbRaw);
        $this->assertStringNotContainsString($a['access_token'], $lbRaw);

        // After rematch returns room to lobby, review endpoint is locked again (409)
        $this->action($a, 'rematch')->assertOk();
        $this->withToken($a['access_token'])
            ->getJson("/api/rooms/{$a['room_id']}/results/{$resultId}/review")
            ->assertStatus(409);
    }

    public function test_legacy_match_without_answer_reviews_returns_unavailable_honestly(): void
    {
        [$a, $b] = $this->startRoom('LegacyA', 'LegacyB');
        $result = CranialMatchResult::create([
            'id' => (string) Str::uuid(),
            'cranial_room_id' => $a['room_id'],
            'match_index' => 1,
            'winner_player_id' => $a['player_id'],
            'scores' => [
                ['id' => $a['player_id'], 'name' => 'LegacyA', 'score' => 50],
                ['id' => $b['player_id'], 'name' => 'LegacyB', 'score' => 20],
            ],
            'answer_reviews' => null,
        ]);

        $room = CranialRoom::query()->findOrFail($a['room_id']);
        $state = $room->state;
        $state['phase'] = 'finished';
        $state['result_id'] = $result->id;
        $state['winner_player_id'] = $a['player_id'];
        $state['players'][0]['score'] = 50;
        $state['players'][1]['score'] = 20;
        $room->update(['state' => $state]);

        $snapshot = $this->state($a);
        $this->assertSame('finished', $snapshot['phase']);
        $this->assertFalse($snapshot['result_summary']['available']);
        $this->assertSame(50, $snapshot['players'][0]['score']);

        $review = $this->withToken($a['access_token'])
            ->getJson("/api/rooms/{$a['room_id']}/results/{$result->id}/review")
            ->assertOk()
            ->json('data');
        $this->assertFalse($review['reviews_available']);
        $this->assertSame('Rincian jawaban tidak tersedia.', $review['message']);
        $this->assertNull($review['summary']);
        $this->assertSame([], $review['items']);
    }

    public function test_public_leaderboard_reads_top_10_from_match_results_without_merging_or_legacy_rows(): void
    {
        // Legacy manual/dummy rows must NEVER appear in public leaderboard
        Leaderboard::create(['nama_pemain' => 'LegacyGhost', 'total_poin' => 99999]);

        // Create 6 completed matches = 12 individual player scores
        $created = [];
        for ($i = 1; $i <= 6; $i++) {
            $room = CranialRoom::create([
                'id' => (string) Str::uuid(),
                'code' => 'LB'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'state' => ['version' => 1, 'phase' => 'finished'],
            ]);
            $p1Score = match ($i) {
                1 => 50,
                2 => 100, // older 100
                3 => 100, // newer 100 (should rank above match 2!)
                4 => 40,
                5 => 80,
                6 => 10,  // outside top 10
            };
            $p2Score = match ($i) {
                1 => 60,
                2 => 30,
                3 => 70,
                4 => 20,
                5 => 90,
                6 => 5,   // outside top 10
            };
            $result = CranialMatchResult::create([
                'id' => (string) Str::uuid(),
                'cranial_room_id' => $room->id,
                'match_index' => 1,
                'winner_player_id' => null,
                'scores' => [
                    ['id' => (string) Str::uuid(), 'name' => $i <= 3 ? 'SameName' : "Player{$i}A", 'score' => $p1Score],
                    ['id' => (string) Str::uuid(), 'name' => "Player{$i}B", 'score' => $p2Score],
                ],
                'answer_reviews' => null,
            ]);
            $result->forceFill(['created_at' => now()->subMinutes(10 - $i), 'updated_at' => now()->subMinutes(10 - $i)])->save();
            $created[] = $result;
        }

        $resp = $this->getJson('/api/leaderboard')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $data = $resp->json('data');

        $this->assertSame('success', $resp->json('status'));
        $this->assertCount(10, $data);

        // Verify exact Top 10 order: score DESC, newest created_at DESC, deterministic tie-breaker
        $expected = [
            ['SameName', 100],   // match 3 (newer)
            ['SameName', 100],   // match 2 (older)
            ['Player5B', 90],
            ['Player5A', 80],
            ['Player3B', 70],
            ['Player1B', 60],
            ['SameName', 50],    // duplicate name NOT merged or accumulated!
            ['Player4A', 40],
            ['Player2B', 30],
            ['Player4B', 20],
        ];
        foreach ($expected as $idx => [$name, $score]) {
            $this->assertSame($idx + 1, $data[$idx]['id']);
            $this->assertSame($name, $data[$idx]['nama_pemain']);
            $this->assertSame($score, $data[$idx]['total_poin']);
            $this->assertSame(['id', 'nama_pemain', 'total_poin', 'created_at'], array_keys($data[$idx]));
        }

        // Legacy ghost is absent, and low scores (10, 5) are excluded from Top 10
        $names = array_column($data, 'nama_pemain');
        $this->assertNotContains('LegacyGhost', $names);
        $this->assertNotContains('Player6A', $names);
        $this->assertNotContains('Player6B', $names);

        // Legacy admin endpoint remains protected and untouched
        $this->postJson('/api/leaderboard', ['nama_pemain' => 'Anon', 'total_poin' => 5000])->assertUnauthorized();
    }
}
