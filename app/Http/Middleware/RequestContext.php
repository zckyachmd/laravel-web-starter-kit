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

        return Context::scope(function () use ($request, $next, $id, $start): Response {
            $response = $next($request);
            $response->headers->set('X-Request-ID', $id);

            $response->headers->set('X-Content-Type-Options', 'nosniff');
            $response->headers->set('X-Frame-Options', 'DENY');
            $response->headers->set('Referrer-Policy', 'no-referrer');
            $response->headers->set('Content-Security-Policy', "object-src 'none'; base-uri 'self'; frame-ancestors 'none'");

            if ($request->isSecure()) {
                $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
            }

            if ($request->is('admin', 'admin/*', 'account', 'account/*') ||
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
