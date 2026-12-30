<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CranialMatchResult;
use App\Models\Leaderboard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LeaderboardApiController extends Controller
{
    /**
     * Public Top 10 leaderboard derived from completed cranial_match_results.
     * Legacy leaderboards table is preserved untouched and no longer feeds this endpoint.
     */
    public function index()
    {
        $entries = [];
        $results = CranialMatchResult::query();
        if (Schema::hasColumn('cranial_match_results', 'leaderboard_hidden')) {
            $results->where('leaderboard_hidden', false);
        }
        $results = $results
            ->select(['id', 'scores', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        foreach ($results as $result) {
            $scores = is_array($result->scores) ? array_values($result->scores) : [];
            $timestamp = $result->created_at?->getTimestampMs() ?? 0;
            $createdAtIso = $result->created_at?->toISOString();

            foreach ($scores as $slot => $player) {
                if (! is_array($player)) {
                    continue;
                }
                $name = is_string($player['name'] ?? null) ? trim($player['name']) : '';
                $score = $player['score'] ?? null;
                if ($name === '' || ! is_int($score) || $score < 0) {
                    continue;
                }
                $entries[] = [
                    'nama_pemain' => $name,
                    'total_poin' => $score,
                    'created_at' => $createdAtIso,
                    '_ts' => $timestamp,
                    '_result_id' => (string) $result->id,
                    '_slot' => (int) $slot,
                ];
            }
        }

        usort($entries, static function (array $a, array $b): int {
            if ($a['total_poin'] !== $b['total_poin']) {
                return $b['total_poin'] <=> $a['total_poin'];
            }
            if ($a['_ts'] !== $b['_ts']) {
                return $b['_ts'] <=> $a['_ts'];
            }
            $idCmp = strcmp($b['_result_id'], $a['_result_id']);
            if ($idCmp !== 0) {
                return $idCmp;
            }

            return $a['_slot'] <=> $b['_slot'];
        });

        $topPlayers = [];
        foreach (array_slice($entries, 0, 10) as $index => $entry) {
            $topPlayers[] = [
                'id' => $index + 1,
                'nama_pemain' => $entry['nama_pemain'],
                'total_poin' => $entry['total_poin'],
                'created_at' => $entry['created_at'],
            ];
        }

        return response()
            ->json([
                'status' => 'success',
                'data' => $topPlayers,
            ], 200)
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_pemain' => 'required|string|max:100',
            'total_poin' => 'required|integer',
        ]);

        $score = Leaderboard::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Skor berhasil masuk leaderboard',
            'data' => $score
        ], 201);
    }

    public function destroy($id)
    {
        $score = Leaderboard::find($id);
        if (!$score) {
            return response()->json(['status' => 'error', 'message' => 'Data tidak ditemukan'], 404);
        }

        $score->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Data leaderboard berhasil dihapus'
        ], 200);
    }
}
