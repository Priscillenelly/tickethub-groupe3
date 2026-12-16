<?php

use App\Http\Controllers\Api\V2\EventController;
use Illuminate\Support\Facades\Route;

Route::get('events', [EventController::class, 'index']);

Route::get('events/{event}', [EventController::class, 'show'])
    ->whereNumber('event');
