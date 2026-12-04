<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class ResolvePreviewLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->environment(['local', 'testing'])) {
            return $next($request);
        }

        $previous = App::currentLocale();
        $selected = $request->query->all()['lang'] ?? null;
        if (in_array($selected, ['en', 'id'], true)) {
            $request->session()->put('design_system.locale', $selected);
        }

        $locale = $request->session()->get('design_system.locale', $previous);
        if (! in_array($locale, ['en', 'id'], true)) {
            $locale = $previous;
        }

        App::setLocale($locale);

        try {
            $response = $next($request);
            $response->headers->set('Content-Language', $locale);

            return $response;
        } finally {
            App::setLocale($previous);
        }
    }
}
