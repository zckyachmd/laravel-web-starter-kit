<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::name('public.')->group(function (): void {
    Route::get('/', fn () => response(__('app.foundation')))->name('home');
});

$verified = Features::enabled(Features::emailVerification()) ? ['verified'] : [];

Route::prefix('admin')->name('admin.')->middleware(['auth', ...$verified, 'can:access-admin'])->group(function (): void {
    Route::get('/', fn () => abort(404))->name('index');
});

Route::prefix('account')->name('account.')->middleware(['auth', ...$verified])->group(function (): void {
    Route::get('/', fn () => abort(404))->name('index');
});
