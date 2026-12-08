<?php

use App\Http\Middleware\PrepareAuthenticationRequest;
use App\Http\Middleware\ProtectAuthenticationFactors;
use Laravel\Fortify\Features;

return [

    /*
    |--------------------------------------------------------------------------
    | Fortify Routes and Authentication
    |--------------------------------------------------------------------------
    |
    | Start with the package config shipped by the version in composer.lock.
    | The web guard, identity fields, and middleware are starter-kit choices.
    | The login field accepts a username or email; the broker handles resets.
    |
    */

    'guard' => 'web',
    'middleware' => ['web', PrepareAuthenticationRequest::class, ProtectAuthenticationFactors::class],
    'auth_middleware' => 'auth',
    // Broker name from config/auth.php. The login field accepts username or
    // email; 'email' below is the address field for reset and verification.
    'passwords' => 'users',
    'username' => 'login',
    'email' => 'email',

    /*
    |--------------------------------------------------------------------------
    | Views and Post-Authentication Entry
    |--------------------------------------------------------------------------
    |
    | Fortify renders the app's Blade views. /account forwards to the dashboard.
    | Empty prefix and domain settings preserve the native authentication URLs.
    | Identity normalization is performed by the starter kit middleware.
    |
    */

    'views' => true,
    'home' => '/dashboard',
    'prefix' => '',
    'domain' => null,
    // Login and identity normalization is handled by the starter kit.
    'lowercase_usernames' => false,

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    |
    | The application Fortify service provider registers these named limiters.
    | They apply to password sign-in and the configured authentication factors.
    |
    */

    'limiters' => [
        'login' => 'login',
        'two-factor' => 'auth-factor',
        'passkeys' => 'auth-factor',
    ],

    /*
    |--------------------------------------------------------------------------
    | Route Paths
    |--------------------------------------------------------------------------
    |
    | Null preserves the native Fortify route path. If you override a path,
    | recheck signed links, form actions, redirects, and browser tests.
    |
    */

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

    /*
    |--------------------------------------------------------------------------
    | Redirects
    |--------------------------------------------------------------------------
    |
    | Null preserves the default redirect for each Fortify flow.
    | Use the home setting above for the usual post-authentication destination.
    |
    */

    'redirects' => [
        'login' => null,
        'logout' => null,
        'password-confirmation' => null,
        'register' => null,
        'email-verification' => null,
        'password-reset' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Passkey Origin and RP Settings
    |--------------------------------------------------------------------------
    |
    | APP_URL must match the browser origin (scheme, host, and port). The RP ID
    | normally matches its host. Keep the user-handle secret stable across
    | APP_KEY rotations. The browser timeout is expressed in milliseconds.
    |
    */

    'passkeys' => [
        'relying_party_id' => env('AUTH_PASSKEY_RP_ID', parse_url(env('APP_URL', 'http://localhost:8000'), PHP_URL_HOST)),
        'allowed_origins' => [env('APP_URL', 'http://localhost:8000')],
        'user_handle_secret' => env('AUTH_PASSKEY_USER_HANDLE_SECRET', env('APP_KEY')),
        'timeout' => 60000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation
    |--------------------------------------------------------------------------
    |
    | AUTH_PASSWORD_CONFIRMATION controls access to the confirmation routes.
    | AUTH_PASSWORD_TIMEOUT in config/auth.php sets how long confirmation lasts.
    |
    */

    'confirmation' => env('AUTH_PASSWORD_CONFIRMATION', true),

    /*
    |--------------------------------------------------------------------------
    | Optional Authentication Features
    |--------------------------------------------------------------------------
    |
    | These .env flags make features available app-wide. Registration, verification,
    | 2FA, and passkeys are opt-in. Factor setup requires password confirmation.
    | Users manage enrolled factors in Account → Security, not in .env.
    |
    */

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
