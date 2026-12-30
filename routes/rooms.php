<?php

use App\Http\Controllers\Api\CranialRoomController;
use Illuminate\Support\Facades\Route;

Route::prefix('rooms')->name('rooms.')->group(function (): void {
    Route::post('/', [CranialRoomController::class, 'store'])->middleware('throttle:30,1,cranial-room-entry')->name('store');
    Route::post('/join', [CranialRoomController::class, 'join'])->middleware('throttle:30,1,cranial-room-entry')->name('join');
    Route::get('/{room}/state', [CranialRoomController::class, 'show'])->whereUuid('room')->middleware('throttle:240,1,cranial-room-state')->name('state');
    Route::post('/{room}/actions', [CranialRoomController::class, 'action'])->whereUuid('room')->middleware('throttle:120,1,cranial-room-action')->name('actions');
    Route::get('/{room}/results/{result}/review', [CranialRoomController::class, 'review'])->whereUuid(['room', 'result'])->middleware('throttle:120,1,cranial-room-review')->name('review');
});
