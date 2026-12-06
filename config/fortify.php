<?php

use App\Http\Middleware\PrepareAuthenticationRequest;
use App\Http\Middleware\ProtectAuthenticationFactors;
use Laravel\Fortify\Features;

return [
    // Baseline: config shipped by the locked laravel/fortify package (see composer.lock).
    // Reconcile with that file when upgrading Fortify; this starter kit adds the
    // middleware, identifier, redirect, rate limits and opt-in flags noted below.

    // Keep Fortify on the browser session guard. The starter kit middleware
    // normalizes auth input and protects the lifetime and state of factor challenges.
    'guard' => 'web',
    'middleware' => ['web', PrepareAuthenticationRequest::class, ProtectAuthenticationFactors::class],
    'auth_middleware' => 'auth',
    // Broker name from config/auth.php. The login field accepts username or
    // email; 'email' below is the address field for reset and verification.
    'passwords' => 'users',
    'username' => 'login',
    'email' => 'email',
    // Serve Blade auth views. /account is the post-auth entry and forwards to
    // the dashboard; per-flow overrides below take precedence when configured.
    'views' => true,
    'home' => '/account',
    'prefix' => '',
    'domain' => null,
    // Login and identity normalization is handled by the starter kit.
    'lowercase_usernames' => false,

    // Named Laravel rate limiters registered by App\Providers\FortifyServiceProvider.
    'limiters' => [
        'login' => 'login',
        'two-factor' => 'auth-factor',
        'passkeys' => 'auth-factor',
    ],

    // Leave overrides null to keep Fortify's native paths. Recheck form actions,
    // redirects and browser tests before changing an auth URL.
    'paths' => [
        'login' => null,
        'logout' => null,
        'password' => [
            'request' => null,
            'reset' => null,
            'email' => null,
            'update' => null,
            'confirm' => null,
            'confirmation' => null,
        ],
        'register' => null,
        'verification' => [
            'notice' => null,
            'verify' => null,
            'send' => null,
        ],
        'user-profile-information' => [
            'update' => null,
        ],
        'user-password' => [
            'update' => null,
        ],
        'two-factor' => [
            'login' => null,
            'enable' => null,
            'confirm' => null,
            'disable' => null,
            'qr-code' => null,
            'secret-key' => null,
            'recovery-codes' => null,
        ],
        'passkey' => [
            'login-options' => null,
            'login' => null,
            'confirm-options' => null,
            'confirm' => null,
            'registration-options' => null,
            'store' => null,
            'destroy' => null,
        ],
    ],
    // Successful auth flows use Fortify's defaults unless overridden here.
    'redirects' => [
        'login' => null,
        'logout' => null,
        'password-confirmation' => null,
        'register' => null,
        'email-verification' => null,
        'password-reset' => null,
    ],
    // APP_URL must match the browser origin exactly (scheme, hostname and port).
    // The RP ID normally matches its host. Keep the user-handle secret stable
    // across APP_KEY rotations. Timeout is Fortify's browser timeout in milliseconds.
    'passkeys' => [
        'relying_party_id' => env('AUTH_PASSKEY_RP_ID', parse_url(env('APP_URL', 'http://localhost:8000'), PHP_URL_HOST)),
        'allowed_origins' => [env('APP_URL', 'http://localhost:8000')],
        'user_handle_secret' => env('AUTH_PASSKEY_USER_HANDLE_SECRET', env('APP_KEY')),
        'timeout' => 60000,
    ],
    // This starter-kit switch controls availability of the password confirmation
    // routes. AUTH_PASSWORD_TIMEOUT separately sets how long confirmation lasts.
    'confirmation' => env('AUTH_PASSWORD_CONFIRMATION', true),

    // These switches govern availability for the whole app, not a user's settings.
    // Registration, email verification, 2FA and passkeys are opt-in. Factor setup
    // requires password confirmation; enrolled users manage factors under /account/security.
    'features' => array_keys(array_filter([
        Features::registration() => env('AUTH_REGISTRATION', false),
        Features::emailVerification() => env('AUTH_EMAIL_VERIFICATION', false),
        Features::resetPasswords() => env('AUTH_PASSWORD_RESET', true),
        Features::updatePasswords() => env('AUTH_PASSWORD_UPDATE', true),
        Features::updateProfileInformation() => env('AUTH_PROFILE_UPDATE', true),
        Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]) => env('AUTH_TWO_FACTOR', false) && env('AUTH_PASSWORD_CONFIRMATION', true),
        Features::passkeys(['confirmPassword' => true]) => env('AUTH_PASSKEYS', false) && env('AUTH_PASSWORD_CONFIRMATION', true),
    ])),
];
