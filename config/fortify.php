<?php

use App\Http\Middleware\PrepareAuthenticationRequest;
use App\Http\Middleware\ProtectAuthenticationFactors;
use Laravel\Fortify\Features;

return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'login',
    'email' => 'email',
    'lowercase_usernames' => false,
    'home' => '/account',
    'middleware' => ['web', PrepareAuthenticationRequest::class, ProtectAuthenticationFactors::class],
    'limiters' => ['login' => 'login', 'two-factor' => 'auth-factor', 'passkeys' => 'auth-factor'],
    'passkeys' => [
        'relying_party_id' => env('AUTH_PASSKEY_RP_ID', parse_url(env('APP_URL', 'http://localhost:8000'), PHP_URL_HOST)),
        'allowed_origins' => [env('APP_URL', 'http://localhost:8000')],
        'user_handle_secret' => env('AUTH_PASSKEY_USER_HANDLE_SECRET', env('APP_KEY')),
    ],
    'views' => true,
    'confirmation' => env('AUTH_PASSWORD_CONFIRMATION', true),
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
