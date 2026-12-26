<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LinkController;
use App\Http\Controllers\Api\WordPressController;

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::post('/shorten', [LinkController::class, 'apiStore'])->name('api.shorten');
    Route::get('/links', [LinkController::class, 'apiList'])->name('api.links');
    Route::get('/stats/{code}', [LinkController::class, 'apiStats'])->name('api.stats');
});

// WordPress Integration API Routes
Route::prefix('wp')->middleware('throttle:120,1')->group(function () {
    Route::get('/link/{code}', [WordPressController::class, 'getLink']);
    Route::post('/click', [WordPressController::class, 'recordClick']);
    Route::get('/test', [WordPressController::class, 'testConnection']);
});
