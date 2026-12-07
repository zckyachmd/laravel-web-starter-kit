<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class ResolveWebLocale
{
    private const SUPPORTED = ['en', 'id'];

    private const BROWSER_SESSION = 'ui.locale';

    private const PREVIEW_SESSION = 'design_system.locale';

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
        $preview = app()->environment(['local', 'testing']) && $request->routeIs('dev.*');
        $session = $request->session();
        $selected = $request->query->all()['lang'] ?? null;

        if (($preview || self::canSwitchOn($request)) && in_array($selected, self::SUPPORTED, true)) {
            $session->put($preview ? self::PREVIEW_SESSION : self::BROWSER_SESSION, $selected);
        }

        $previous = App::currentLocale();
        $browserLocale = $session->get(self::BROWSER_SESSION);
        $locale = in_array($browserLocale, self::SUPPORTED, true) ? $browserLocale : $previous;

        if ($preview) {
            // A preview selection stays local to the catalog. Before a choice,
            // previews inherit the browser language just like the live UI.
            $previewLocale = $session->get(self::PREVIEW_SESSION);
            if (in_array($previewLocale, self::SUPPORTED, true)) {
                $locale = $previewLocale;
            }
        } elseif (! in_array($browserLocale, self::SUPPORTED, true)) {
            return $next($request);
        }

        App::setLocale($locale);

        try {
            $response = $next($request);
            if ($preview || ! $response->headers->has('Content-Language')) {
                $response->headers->set('Content-Language', $locale);
            }

            return $response;
        } finally {
            App::setLocale($previous);
        }
    }
}
