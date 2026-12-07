<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PrepareAuthenticationRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->route()?->named('password.confirm', 'password.confirm.store', 'password.confirmation')) {
            abort_unless(config('fortify.confirmation'), 404);
        }

        if ($request->isMethodSafe()) {
            return $next($request);
        }

        $intended = $request->session()->get('url.intended');
        if (is_string($intended)) {
            $origin = $request->getSchemeAndHttpHost();
            if (str_starts_with($intended, $origin.'/')) {
                $intended = substr($intended, strlen($origin));
            }

            if (str_starts_with($intended, '/') && ! str_starts_with($intended, '//') &&
                ! str_contains($intended, chr(92))) {
                $request->session()->put('url.intended', $intended);
            } else {
                $request->session()->forget('url.intended');
            }
        }

        foreach (['login', 'username', 'email'] as $field) {
            $value = $request->input($field);
            if (is_string($value)) {
                $request->merge([$field => Str::lower(trim($value))]);
            }
        }

        if ($request->route()?->named('password.update')) {
            $request->validate(['token' => ['required', 'string', 'max:255']]);
        }

        return match ($request->route()?->getName()) {
            'password.email', 'password.update', 'register.store', 'password.confirm.store',
            'user-password.update', 'user-profile-information.update' => app(ThrottleRequests::class)->handle($request, $next, 'auth-write'),
            default => $next($request),
        };
    }
}
