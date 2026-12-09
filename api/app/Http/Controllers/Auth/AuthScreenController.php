<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\AccountPasswordBroker;
use App\Models\User;
use App\Support\LoginSsrBody;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ViewErrorBag;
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
            'forgot-password' => ($request->query->all()['reset'] ?? null) === 'invalid'
                ? $this->invalidResetScreen()
                : ($status === __('auth.reset_link')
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
                    ]),
            'reset-password' => $this->resetScreen($request),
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

        $view = match (true) {
            $screen === 'update-password' => 'pages.account.security.password',
            $screen === 'confirm-password' && config('app.react_workspace') === true => 'pages.auth.confirm-password',
            default => 'pages.auth.screen',
        };

        $notice = match ($status) {
            Fortify::PASSWORD_UPDATED => __('auth-screens.messages.password_updated'),
            'verification-link-sent' => __('auth-screens.messages.verification_sent'),
            __('passwords.reset') => __('passwords.reset'),
            default => null,
        };

        $loginPage = $screen === 'login' ? $this->loginPresentation($request, $data, $notice) : null;

        return view($view, [
            'screen' => $screen,
            'status' => $notice,
            ...$data,
            ...($loginPage === null ? [] : [
                'loginPage' => $loginPage,
                'loginSsrBody' => LoginSsrBody::render($request, $loginPage),
            ]),
        ]);
    }

    /**
     * @param  array{action: string, fields: list<string>, fieldLinks: array<string, array{url: string, label: string}>, navigation: ?array{url: string, label: string}, prompt: string}  $login
     * @return array<string, mixed>
     */
    private function loginPresentation(Request $request, array $login, ?string $notice): array
    {
        $errors = $request->session()->get('errors', new ViewErrorBag);
        $identifier = $request->old('login');
        $fields = [];
        foreach ($login['fields'] as $name) {
            $fields[$name] = [
                'label' => __('auth-screens.fields.'.$name),
                'value' => $name === 'login' && is_string($identifier) ? $identifier : null,
                'hint' => null,
                'error' => $errors->first($name) ?: null,
                'link' => $login['fieldLinks'][$name] ?? null,
            ];
        }

        return [
            'screen' => 'login',
            'language' => app()->getLocale(),
            'fields' => $fields,
            'rememberLabel' => __('auth-screens.remember'),
            'submitLabel' => __('auth-screens.screens.login.action'),
            'action' => $login['action'],
            'csrf' => $request->session()->token(),
            'status' => $notice,
            'errors' => array_merge(...array_values(array_diff_key($errors->getMessages(), $fields))),
            'errorHeading' => __('auth-screens.messages.form_error'),
            'passkey' => Route::has('login.passkey')
                ? ['url' => route('login.passkey'), 'label' => __('auth-screens.passkey.title')]
                : null,
            'navigation' => isset($login['navigation'])
                ? $login['navigation'] + ['prompt' => __('auth-screens.prompts.'.$login['prompt'])]
                : null,
        ];
    }

    /** @return array<string, mixed> */
    private function resetScreen(Request $request): array
    {
        $broker = Password::broker(config('fortify.passwords'));
        $token = $request->route('token');
        $email = $broker instanceof AccountPasswordBroker
            ? $broker->previewResetEmail($request->query->all()['email'] ?? null, $token)
            : null;

        if ($email === null) {
            return $this->invalidResetScreen();
        }

        return [
            'action' => route('password.update'),
            'fields' => ['email', 'new_password', 'password_confirmation'],
            'resetToken' => $token,
            'fieldValues' => ['email' => $email],
            'readOnlyFields' => ['email'],
            'backLink' => ['url' => route('login'), 'label' => __('auth-screens.links.back_to_login')],
        ];
    }

    /** @return array<string, mixed> */
    private function invalidResetScreen(): array
    {
        return [
            'screen' => 'reset-invalid',
            'context' => 'security',
            'showAction' => false,
            'recoveryLink' => route('password.request'),
            'navigation' => ['url' => route('login'), 'label' => __('auth-screens.links.back_to_login')],
        ];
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
