<?php

use App\Http\Middleware\CheckAccountSession;
use App\Http\Middleware\PrepareAuthenticationRequest;
use App\Http\Middleware\RequestContext;
use App\Http\Middleware\ResolveDefaultLocale;
use App\Http\Middleware\ResolveWebPreferences;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [CheckAccountSession::class, ResolveWebPreferences::class]);
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            CheckAccountSession::class,
        );
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            PrepareAuthenticationRequest::class,
        );
        $middleware->trustHosts(subdomains: false);
        // This allowlisted, client-written cookie only controls error-page colors.
        $middleware->encryptCookies(except: ['starter_kit_appearance']);
        $middleware->trimStrings(except: [fn (Request $request): bool => $request->is('api/v1/users')]);
        $middleware->redirectUsersTo('/dashboard');
        $middleware->prepend([RequestContext::class, ResolveDefaultLocale::class]);
        $middleware->redirectGuestsTo(fn () => Route::has('login') ? route('login') : null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['token', 'code', 'recovery_code', 'credential']);
        $shouldRenderJson = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        $exceptions->render(function (Throwable $error, Request $request) {
            if (! $request->is('api/v1/users', 'api/v1/users/*', 'api/v1/account/profile', 'api/v1/account/profile-shell', 'api/v1/account/avatar', 'api/v1/account/preferences', 'api/v1/account/security') || $error instanceof HttpResponseException) {
                return null;
            }

            $status = match (true) {
                $error instanceof AuthenticationException => 401,
                $error instanceof HttpExceptionInterface => $error->getStatusCode(),
                default => 500,
            };
            $code = match ($status) {
                401 => 'unauthenticated',
                403 => 'forbidden',
                404 => 'not_found',
                default => $status >= 500 ? 'server_error' : 'http_error',
            };

            return response()->json(['code' => $code], $status, $error instanceof HttpExceptionInterface ? $error->getHeaders() : []);
        });

        $exceptions->render(function (AuthenticationException $error, Request $request) use ($shouldRenderJson) {
            if (! Route::has('login')) {
                return $shouldRenderJson($request)
                    ? response()->json(['message' => __('auth.unauthenticated')], 401)
                    : response()->view('errors.401', [], 401);
            }

            return null;
        });

        $exceptions->report(function (Throwable $error): ?bool {
            if (! Context::get('request_id')) {
                return null;
            }

            Log::error('http.request.failed', [
                'exception_type' => $error::class,
            ]);

            return false;
        });
        $exceptions->shouldRenderJsonWhen($shouldRenderJson);
    })->create();
