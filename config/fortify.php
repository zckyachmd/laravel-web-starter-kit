<?php

use App\Http\Middleware\PrepareAuthenticationRequest;
use Laravel\Fortify\Features;

return [
    'guard' => 'web',
    'passwords' => 'users',
    'username' => 'login',
    'email' => 'email',
    'lowercase_usernames' => false,
    'home' => '/account',
    'middleware' => ['web', PrepareAuthenticationRequest::class],
    'limiters' => ['login' => 'login'],
    'views' => true,
    'confirmation' => env('AUTH_PASSWORD_CONFIRMATION', true),
    'features' => array_keys(array_filter([
        Features::registration() => env('AUTH_REGISTRATION', false),
        Features::emailVerification() => env('AUTH_EMAIL_VERIFICATION', false),
        Features::resetPasswords() => env('AUTH_PASSWORD_RESET', true),
        Features::updatePasswords() => env('AUTH_PASSWORD_UPDATE', true),
        Features::updateProfileInformation() => env('AUTH_PROFILE_UPDATE', true),
    ])),
];
