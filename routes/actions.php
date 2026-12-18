<?php

declare(strict_types=1);

use ElSchneider\StatamicAdminBar\Http\Controllers\ActionController;
use ElSchneider\StatamicAdminBar\Http\Controllers\AdminBarController;
use ElSchneider\StatamicAdminBar\Http\Controllers\CacheController;
use ElSchneider\StatamicAdminBar\Http\Controllers\EntryController;
use ElSchneider\StatamicAdminBar\Http\Middleware\EnsureCanViewAdminBar;
use ElSchneider\StatamicAdminBar\Http\Middleware\SetAdminBarLocale;
use Illuminate\Support\Facades\Route;
use Statamic\Http\Middleware\CP\AuthenticateSession;
use Statamic\Http\Middleware\CP\AuthGuard;

Route::middleware([AuthGuard::class, AuthenticateSession::class, SetAdminBarLocale::class, EnsureCanViewAdminBar::class])
    ->name('admin-bar.')
    ->group(function (): void {
        Route::get('/', AdminBarController::class)->name('data');

        Route::put('entry/{id}', [EntryController::class, 'update'])->name('entry.update');

        Route::middleware('can:access cache utility')->group(function (): void {
            Route::get('cache/stats', [CacheController::class, 'stats'])->name('cache.stats');
            Route::post('cache/{type}', [CacheController::class, 'clear'])
                ->whereIn('type', ['all', 'stache', 'static', 'application', 'image'])
                ->name('cache.clear');
        });

        Route::post('actions/{id}', ActionController::class)->name('action');
    });
