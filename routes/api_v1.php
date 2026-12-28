<?php

use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\TokenController;
use Illuminate\Support\Facades\Route;

Route::get('events', [EventController::class, 'index']);
Route::get('events/{event}', [EventController::class, 'show'])->whereNumber('event');
Route::post('auth/tokens', [TokenController::class, 'store'])->middleware('throttle:login');
Route::delete('auth/tokens/current', [TokenController::class, 'destroy'])->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('orders', [OrderController::class, 'store']);
    Route::post('events', [EventController::class, 'store'])->middleware('abilities:events:write');
    Route::patch('events/{event}', [EventController::class, 'update'])->middleware('abilities:events:write');
    Route::post('events/{event}/publish', [EventController::class, 'publish'])->middleware('abilities:events:write');
});
