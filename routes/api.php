<?php

use App\Http\Controllers\Api\BrainMaterialApiController;
use App\Http\Controllers\Api\CardApiController;
use App\Http\Controllers\Api\LeaderboardApiController;
use Illuminate\Support\Facades\Route;

// Endpoint materi otak
Route::apiResource('materials', BrainMaterialApiController::class);

// Endpoint Kartu (GET, POST, PUT, DELETE)
Route::apiResource('cards', CardApiController::class);

// Endpoint Leaderboard
Route::get('/leaderboard', [LeaderboardApiController::class, 'index']);
Route::post('/leaderboard', [LeaderboardApiController::class, 'store']);
Route::delete('/leaderboard/{id}', [LeaderboardApiController::class, 'destroy']);
