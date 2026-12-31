<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\CranialLeaderboardController;
use App\Http\Controllers\Admin\CranialLearningMaterialController;
use App\Http\Controllers\Admin\QuizQuestionController;
use App\Models\Card;
use App\Models\CranialMatchResult;
use App\Services\CranialLearningCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    $features = [
        [
            'icon' => 'bi-controller',
            'title' => 'Mode Play',
            'desc' => 'Latihan interaktif untuk menguji pemahaman struktur dan fungsi bagian otak.',
        ],
        [
            'icon' => 'bi-book-half',
            'title' => 'Mode Learn',
            'desc' => 'Materi edukasi visual yang ringkas dan mudah dipelajari sebelum mulai kuis.',
        ],
        [
            'icon' => 'bi-trophy-fill',
            'title' => 'Leaderboard',
            'desc' => 'Catatan skor pemain untuk memantau progres belajar dan pencapaian terbaik.',
        ],
    ];

    $downloads = [
        [
            'platform' => 'Android Mobile',
            'icon' => 'bi-android2',
            'version' => null,
            'note' => 'Paket Android sedang dipersiapkan untuk pengujian dan belum tersedia untuk diunduh.',
            'url' => 'https://tengkusyamil15.itch.io/kelompok5-cranial-lens',
            'label' => 'Download Android',
        ],
    ];

    // Isi dengan ID video YouTube. Kosongkan (null) kalau mau balik pakai preview.png
        $gameplayYoutubeId = '8Vgb-a54NwY';
        $gameplayPreviewUrl = is_file(public_path('images/preview.png')) ? asset('images/preview.png') : null;

        return view('pages.home', compact('features', 'downloads', 'gameplayPreviewUrl', 'gameplayYoutubeId'));

})->name('home');

Route::get('/admin/login', [AdminAuthController::class, 'create'])
    ->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'store'])
    ->middleware('throttle:5,1,cranial-admin-login')
    ->name('admin.login.store');
Route::post('/admin/logout', [AdminAuthController::class, 'destroy'])
    ->middleware('auth:web')
    ->name('admin.logout');

Route::middleware(['auth:web', 'can:access-admin'])->group(function (): void {
    Route::delete('/admin/leaderboard', [CranialLeaderboardController::class, 'clear'])
        ->name('admin.leaderboard.clear');
    Route::put('/admin/materials/{nerve}', [CranialLearningMaterialController::class, 'update'])
        ->whereNumber('nerve')
        ->name('admin.materials.update');
    Route::post('/admin/questions', [QuizQuestionController::class, 'store'])
        ->name('admin.questions.store');

    Route::put('/admin/questions/{question}', [QuizQuestionController::class, 'update'])
        ->whereNumber('question')
        ->name('admin.questions.update');
    Route::delete('/admin/questions/{question}', [QuizQuestionController::class, 'destroy'])
        ->whereNumber('question')
        ->name('admin.questions.destroy');

    Route::get('/admin', function (Request $request, CranialLearningCatalog $catalog) {
        $editingQuestion = null;
        $selectedAnswer = '';
        if ($request->has('edit_question')) {
            $input = $request->validate(['edit_question' => ['required', 'integer', 'min:1']]);
            $editingQuestion = Card::query()->findOrFail($input['edit_question']);
            foreach (['a', 'b', 'c', 'd'] as $letter) {
                if ($editingQuestion->{'pilihan_'.$letter} === $editingQuestion->jawaban_benar) {
                    $selectedAnswer = $letter;
                    break;
                }
            }
        }
        $materialEditingAvailable = $catalog->canEdit();
        $kartuMateri = $catalog->cards($materialEditingAvailable);

        $questions = Card::query()
            ->latest()
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'questions_page')
            ->withQueryString()
            ->fragment('soal');

        $matchColumns = ['id', 'match_index', 'winner_player_id', 'scores', 'created_at'];
        if (Schema::hasColumns('cranial_match_results', ['duration_ms', 'scanned_materials'])) {
            array_push($matchColumns, 'duration_ms', 'scanned_materials');
        }
        $leaderboardClearAvailable = Schema::hasColumn('cranial_match_results', 'leaderboard_hidden');
        $matches = CranialMatchResult::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20, $matchColumns, 'matches_page')
            ->fragment('sesi')
            ->through(static function (CranialMatchResult $result): array {
                $scores = is_array($result->scores) ? array_values($result->scores) : [];
                $scans = $result->getAttribute('scanned_materials');
                $markersByPlayer = [];
                foreach ($scans ?? [] as $scan) {
                    $playerId = $scan['player_id'] ?? null;
                    $marker = $scan['marker_id'] ?? null;
                    if (is_string($playerId) && is_string($marker) && isset(QuizQuestionController::CRANIAL_NERVES[$marker])) {
                        $markersByPlayer[$playerId][] = $marker;
                    }
                }

                $knownWinner = $result->winner_player_id === null
                    || in_array($result->winner_player_id, array_column($scores, 'id'), true);
                $players = [];

                foreach ([0, 1] as $slot) {
                    $player = is_array($scores[$slot] ?? null) ? $scores[$slot] : [];
                    $playerId = $player['id'] ?? null;
                    $outcome = ! $knownWinner || ! is_string($playerId) ? 'Belum tercatat'
                        : ($result->winner_player_id === null ? 'Seri'
                            : ($result->winner_player_id === $playerId ? 'Menang' : 'Kalah'));
                    $players[] = [
                        'name' => is_string($player['name'] ?? null) ? $player['name'] : 'Belum tercatat',
                        'score' => is_int($player['score'] ?? null) && $player['score'] >= 0 ? $player['score'] : null,
                        'outcome' => $outcome,
                        'scan_markers' => $scans === null || ! is_string($playerId) ? null : ($markersByPlayer[$playerId] ?? []),
                    ];
                }

                $duration = $result->getAttribute('duration_ms');
                $seconds = $duration === null ? null : intdiv($duration, 1000);

                return [
                    'id' => $result->id,
                    'match_index' => $result->match_index,
                    'recorded_at' => $result->created_at?->format('d M Y H:i T') ?? 'Belum tercatat',
                    'duration' => $seconds === null ? null : sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60),
                    'players' => $players,
                ];
            });
        $drawCount = CranialMatchResult::query()->whereNull('winner_player_id')->count();

        $cranialNerves = QuizQuestionController::CRANIAL_NERVES;

        return response()->view('pages.admin', compact('matches', 'drawCount', 'leaderboardClearAvailable', 'kartuMateri', 'materialEditingAvailable', 'questions', 'cranialNerves', 'editingQuestion', 'selectedAnswer'))
            ->header('Cache-Control', 'no-store, private');
    })->name('admin');
});
