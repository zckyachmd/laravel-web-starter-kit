<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class ResolveLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $previous = App::currentLocale();
        $fallback = config('app.fallback_locale');
        $locale = in_array($previous, ['en', 'id'], true) ? $previous
            : (in_array($fallback, ['en', 'id'], true) ? $fallback : 'en');

        App::setLocale($locale);

        try {
            $response = $next($request);
            if (! $response->headers->has('Content-Language')) {
                $response->headers->set('Content-Language', $locale);
            }

            return $response;
        } finally {
            App::setLocale($previous);
        }
    }
}
