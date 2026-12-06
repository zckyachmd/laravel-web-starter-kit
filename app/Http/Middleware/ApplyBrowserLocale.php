<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class ApplyBrowserLocale
{
    public static function canSwitchOn(Request $request): bool
    {
        return $request->isMethodSafe() && $request->routeIs(
            'login', 'login.passkey', 'register', 'password.request', 'password.reset',
            'password.confirm', 'verification.notice', 'two-factor.login',
            'account.password.edit', 'account.security',
        );
    }

    public function handle(Request $request, Closure $next): Response
    {
        $selected = $request->query->all()['lang'] ?? null;
        if (self::canSwitchOn($request) && in_array($selected, ['en', 'id'], true)) {
            $request->session()->put('ui.locale', $selected);
        }

        $locale = $request->session()->get('ui.locale');
        if (! in_array($locale, ['en', 'id'], true)) {
            return $next($request);
        }

        $previous = App::currentLocale();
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
