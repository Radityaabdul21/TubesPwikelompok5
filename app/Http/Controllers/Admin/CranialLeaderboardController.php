<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CranialMatchResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;

class CranialLeaderboardController extends Controller
{
    public function clear(): RedirectResponse
    {
        abort_unless(Schema::hasColumn('cranial_match_results', 'leaderboard_hidden'), 503, 'Reset leaderboard belum tersedia.');

        // Only hide existing scores. New results remain eligible, and private reviews are retained.
        CranialMatchResult::query()->where('leaderboard_hidden', false)->toBase()->update(['leaderboard_hidden' => true]);

        return redirect()->to(route('admin').'#sesi')
            ->with('leaderboard_success', 'Leaderboard publik dikosongkan. Riwayat pertandingan tetap tersimpan.');
    }
}
