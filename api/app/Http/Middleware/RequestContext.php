<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\HealthCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RequestContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = (string) Str::uuid7();
        $start = hrtime(true);
        $jsonApi = $request->is('api/v1/users', 'api/v1/users/*', 'api/v1/account/profile', 'api/v1/account/profile-shell', 'api/v1/account/avatar', 'api/v1/account/preferences', 'api/v1/account/security', 'api/v1/account/security/confirmation', 'api/v1/account/security/recovery/*', 'api/v1/account/security/authenticator/*', 'api/v1/account/security/sessions', 'api/v1/account/security/sessions/confirm');

        if ($jsonApi) {
            // Keep verification errors in JSON and API query strings out of session navigation history.
            $request->headers->set('Accept', 'application/json');
            $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        }

        return Context::scope(function () use ($request, $next, $id, $start, $jsonApi): Response {
            $response = $next($request);
            $response->headers->set('X-Request-ID', $id);

            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $response->headers->set('X-Frame-Options', 'DENY');
            $response->headers->set('Referrer-Policy', 'no-referrer');
            $response->headers->set('Content-Security-Policy', "object-src 'none'; base-uri 'self'; frame-ancestors 'none'");

            if ($request->isSecure()) {
                $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
            }

            if ($jsonApi || $request->routeIs('password.reset') || $request->is('admin', 'admin/*', 'account', 'account/*', 'dashboard', 'dashboard/*') ||
                str_starts_with($request->route()?->getControllerClass() ?? '', 'Laravel\\Fortify\\')) {
                $response->headers->set('Cache-Control', 'no-store, private');
            }

            $response->headers->set('X-Robots-Tag', 'noindex');

            if (config('observability.request_completion') && $request->route()?->getControllerClass() !== HealthCheck::class) {
                Log::info('http.request.completed', [
                    'route' => $request->route()?->getName(),
                    'method' => $request->getMethod(),
                    'status' => $response->getStatusCode(),
                    'duration_ms' => round((hrtime(true) - $start) / 1_000_000, 2),
                ]);
            }

            return $response;
        }, ['request_id' => $id, 'correlation_id' => $id]);
    }
}
