<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class AuthScreenController
{
    public function __invoke(Request $request, string $screen): View
    {
        $link = static fn (string $route, string $label): array => ['url' => route($route), 'label' => __('auth-screens.links.'.$label)];
        $status = $request->session()->get('status');
        $data = match ($screen) {
            'login' => [
                'action' => route('login.store'),
                'fields' => ['login', 'password'],
                'remember' => true,
                'fieldLinks' => Route::has('password.request') ? ['password' => $link('password.request', 'forgot')] : [],
                'navigation' => Route::has('register') ? $link('register', 'register') : null,
                'prompt' => 'new_account',
            ],
            'register' => [
                'action' => route('register.store'),
                'fields' => ['name', 'username', 'email', 'new_password', 'password_confirmation'],
                'navigation' => $link('login', 'login'),
                'prompt' => 'existing_account',
            ],
            'forgot-password' => $status === __('auth.reset_link')
                ? [
                    'screen' => 'forgot-sent',
                    'showAction' => false,
                    'message' => 'check_spam',
                    'backLink' => $link('password.request', 'change_email'),
                    'navigation' => $link('login', 'back_to_login'),
                ]
                : [
                    'action' => route('password.email'),
                    'fields' => ['email'],
                    'backLink' => $link('login', 'back_to_login'),
                ],
            'reset-password' => [
                'action' => route('password.update'),
                'fields' => ['email', 'new_password', 'password_confirmation'],
                'resetToken' => $request->route('token'),
                'fieldValues' => ['email' => $request->query('email')],
                'backLink' => $link('login', 'back_to_login'),
            ],
            'confirm-password' => [
                'action' => route('password.confirm.store'),
                'fields' => ['password'],
                'passkeyConfirmation' => $this->canConfirmWithPasskey($request),
                'context' => 'security',
                'backLink' => $link('dashboard', 'cancel'),
            ],
            'two-factor' => [
                'screen' => $request->query('method') === 'recovery' ? 'recovery-code' : 'two-factor',
                'action' => route('two-factor.login.store'),
                'fields' => [$request->query('method') === 'recovery' ? 'recovery_code' : 'code'],
                'context' => 'security',
                'navigation' => $request->query('method') === 'recovery'
                    ? $link('two-factor.login', 'authenticator')
                    : ['url' => route('two-factor.login', ['method' => 'recovery']), 'label' => __('auth-screens.links.recovery')],
                'cancelAction' => route('two-factor.cancel'),
            ],
            'update-password' => [
                'action' => route('user-password.update'),
                'method' => 'PUT',
                'fields' => ['current_password', 'new_password', 'password_confirmation'],
                'context' => 'security',
                'backLink' => $link('dashboard', 'back_to_dashboard'),
            ],
            'verify-email' => [
                'action' => route('verification.send'),
                'context' => 'security',
                'message' => 'check_spam',
                'logoutAction' => route('logout'),
            ],
            default => abort(404),
        };

        return view($screen === 'update-password' ? 'pages.account.security.password' : 'pages.auth.screen', [
            'screen' => $screen,
            'status' => match ($status) {
                Fortify::PASSWORD_UPDATED => __('auth-screens.messages.password_updated'),
                'verification-link-sent' => __('auth-screens.messages.verification_sent'),
                __('passwords.reset') => __('passwords.reset'),
                default => null,
            },
            ...$data,
        ]);
    }

    private function canConfirmWithPasskey(Request $request): bool
    {
        $user = $request->user();

        return Features::enabled(Features::passkeys())
            && Route::has('passkey.confirm-options')
            && Route::has('passkey.confirm')
            && $user instanceof User
            && (! Features::enabled(Features::emailVerification()) || $user->hasVerifiedEmail())
            && in_array($request->getSchemeAndHttpHost(), config('passkeys.allowed_origins', []), true)
            && $user->passkeys()->exists();
    }
}
