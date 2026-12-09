<?php

use Illuminate\Foundation\Vite;

$status = 404;
$messageKey = '404';
$reactEntry = null;

if (config('app.react_workspace') === true) {
    try {
        $vite = app(Vite::class);
        if (! $vite->isRunningHot()) {
            // The optional enhancement must always load from this request's origin.
            $path = parse_url($vite->asset('resources/js/pages/errors/not-found.js'), PHP_URL_PATH);
            if (is_string($path) && str_starts_with($path, '/') && ! str_starts_with($path, '//') && ! str_contains($path, '\\')) {
                $reactEntry = $path;
            }
        }
    } catch (Throwable) {
        // A missing or damaged frontend build must never replace the native 404.
    }
}

require __DIR__.'/document.php';
