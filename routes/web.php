<?php

use App\Http\Controllers\DevDesignSystemController;
use App\Http\Middleware\ResolvePreviewLocale;
use Illuminate\Support\Facades\Route;

Route::name('public.')->group(function (): void {
    Route::get('/', fn () => response(__('app.foundation')))->name('home');
});

if (app()->environment(['local', 'testing'])) {
    Route::middleware(ResolvePreviewLocale::class)->group(function (): void {
        Route::get('/__dev/design-system', [DevDesignSystemController::class, 'index'])->name('dev.design-system');
        Route::post('/__dev/design-system', [DevDesignSystemController::class, 'store'])->name('dev.design-system.listing-action');
    });
}

Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:access-admin'])->group(function (): void {
    Route::get('/', fn () => abort(404))->name('index');
});

Route::prefix('account')->name('account.')->middleware('auth')->group(function (): void {
    Route::get('/', fn () => abort(404))->name('index');
});
