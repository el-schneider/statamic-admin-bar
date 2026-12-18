<?php

declare(strict_types=1);

use ElSchneider\StatamicAdminBar\Http\Controllers\ActionController;
use ElSchneider\StatamicAdminBar\Http\Controllers\AdminBarController;
use ElSchneider\StatamicAdminBar\Http\Controllers\CacheController;
use ElSchneider\StatamicAdminBar\Http\Controllers\EntryController;
use ElSchneider\StatamicAdminBar\Http\Middleware\EnsureCanViewAdminBar;
use ElSchneider\StatamicAdminBar\Http\Middleware\SetAdminBarLocale;
use Illuminate\Support\Facades\Route;

Route::middleware([SetAdminBarLocale::class])->group(function (): void {
    // Handles its own authorization so expired sessions return the login prompt payload.
    Route::get('/', AdminBarController::class)->name('admin-bar.data');

    Route::name('admin-bar.')->middleware([EnsureCanViewAdminBar::class])->group(function (): void {
        Route::put('entry/{id}', [EntryController::class, 'update'])->name('entry.update');

        Route::get('cache/stats', [CacheController::class, 'stats'])->name('cache.stats');
        Route::post('cache/{type}', [CacheController::class, 'clear'])->name('cache.clear');

        Route::post('actions/{id}', ActionController::class)->name('action');
    });
});
