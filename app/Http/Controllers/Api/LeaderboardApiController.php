<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Leaderboard;
use Illuminate\Http\Request;

class LeaderboardApiController extends Controller
{
    public function index()
    {
        $topPlayers = Leaderboard::orderBy('total_poin', 'desc')
            ->take(10)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $topPlayers
        ], 200);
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
