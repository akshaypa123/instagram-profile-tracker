<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\WatchlistController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\HealthController;

Route::middleware(['auth'])->group(function () {
    Route::get('/watchlist',               [WatchlistController::class, 'index'])->name('watchlist.index');
    Route::get('/watchlist/create',        [WatchlistController::class, 'create'])->name('watchlist.create');
    Route::post('/watchlist',              [WatchlistController::class, 'store'])->name('watchlist.store');
    Route::get('/watchlist/{profile}',     [WatchlistController::class, 'show'])->name('watchlist.show');
    Route::post('/watchlist/{profile}/refetch', [WatchlistController::class, 'refetch'])->name('watchlist.refetch');
});

Route::post('/webhooks/{provider}', [WebhookController::class, 'handle'])->name('webhooks.handle');
Route::get('/healthz', [HealthController::class, 'check'])->name('health.check');
