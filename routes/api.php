<?php

use App\Http\Controllers\Api\BrainMaterialApiController;
use App\Http\Controllers\Api\CardApiController;
use App\Http\Controllers\Api\LeaderboardApiController;
use App\Services\CranialLearningCatalog;
use Illuminate\Support\Facades\Route;

Route::get('/v2/materials', function (CranialLearningCatalog $catalog) {
    return response()->json([
        'status' => 'success',
        'data' => array_values($catalog->cards($catalog->canEdit())),
    ])->header('Cache-Control', 'no-store');
})->name('materials.public.index');

// Kompatibilitas klien lama: referensi anatomi ini bukan katalog kartu AR.
Route::apiResource('materials', BrainMaterialApiController::class)->only(['index', 'show']);
Route::apiResource('materials', BrainMaterialApiController::class)
    ->only(['store', 'update', 'destroy'])
    ->middleware('admin.api');

// Endpoint Kartu (baca publik sementara menunggu transisi kunci jawaban, tulis/hapus khusus admin)
Route::apiResource('cards', CardApiController::class)->only(['index', 'show']);
Route::apiResource('cards', CardApiController::class)
    ->only(['store', 'update', 'destroy'])
    ->middleware('admin.api');

// Endpoint Leaderboard publik (Top 10 dari cranial_match_results; tulis/hapus tabel legacy khusus admin)
Route::get('/leaderboard', [LeaderboardApiController::class, 'index']);
Route::middleware('admin.api')->group(function (): void {
    Route::post('/leaderboard', [LeaderboardApiController::class, 'store']);
    Route::delete('/leaderboard/{id}', [LeaderboardApiController::class, 'destroy']);
});

Route::get('/v2/cards', [CardApiController::class, 'publicIndex'])->name('cards.public.index');
Route::middleware('admin.api')->group(function (): void {
    Route::get('/admin/cards', [CardApiController::class, 'adminExport'])->name('admin.cards.export');
});

require __DIR__.'/rooms.php';
