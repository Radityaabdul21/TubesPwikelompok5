<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CardApiController;
use App\Http\Controllers\Api\LeaderboardApiController;

// Endpoint Kartu (GET, POST, PUT, DELETE)
Route::apiResource('cards', CardApiController::class);

// Endpoint Leaderboard
Route::get('/leaderboard', [LeaderboardApiController::class, 'index']);
Route::post('/leaderboard', [LeaderboardApiController::class, 'store']);
Route::delete('/leaderboard/{id}', [LeaderboardApiController::class, 'destroy']);
