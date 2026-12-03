<?php

use Illuminate\Support\Facades\Route;

Route::name('public.')->group(function (): void {
    Route::get('/', fn () => response(__('app.foundation')))->name('home');
});

if (app()->environment(['local', 'testing'])) {
    Route::get('/__dev/design-system', function () {
        abort_unless(app()->environment('local') || (app()->environment('testing') && app()->runningUnitTests()), 404);

        $category = request()->query('category');
        $selectedCategory = in_array($category, ['one', 'two'], true) ? $category : null;

        return view('showcase.design-system', compact('selectedCategory'));
    })->name('dev.design-system');
}

Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:access-admin'])->group(function (): void {
    Route::get('/', fn () => abort(404))->name('index');
});

Route::prefix('account')->name('account.')->middleware('auth')->group(function (): void {
    Route::get('/', fn () => abort(404))->name('index');
});
