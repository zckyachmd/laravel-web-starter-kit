<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\ApplicationMode;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckAccountSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! ApplicationMode::current()->hasAccountAccess()) {
            return $next($request);
        }

        $guard = Auth::guard('web');
        $user = $guard->user();

        if ($user instanceof User && (
            ! $user->is_active ||
            ($request->session()->has($guard->getName()) &&
                $request->session()->get('auth.version') !== $user->auth_version)
        )) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $next($request);
    }
}
