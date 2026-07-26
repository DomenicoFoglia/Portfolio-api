<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProjectLikeController;
use App\Http\Controllers\Api\GreetingController;

Route::get('/likes', [ProjectLikeController::class, 'index']);
Route::post('/likes/{project}', [ProjectLikeController::class, 'toggle'])
    ->middleware('throttle:30,1');

Route::get('/greetings', [GreetingController::class, 'index']);
Route::post('/greetings', [GreetingController::class, 'store'])
    ->middleware('throttle:5,1');