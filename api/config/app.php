<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Starter Kit Version and Branding
    |--------------------------------------------------------------------------
    |
    | APP_VERSION is displayed in the workspace footer. APP_BRAND_LOGO is an
    | optional public asset path or HTTPS URL; APP_BRAND_ICON names the fallback
    | icon from the shared icon set.
    |
    */

    'version' => env('APP_VERSION', 'dev'),

    'brand_logo' => env('APP_BRAND_LOGO'),

    'brand_icon' => env('APP_BRAND_ICON', 'layers'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    // Public pages, signed-in application, or both. See docs/M03-04.md.
    'mode' => env('APP_MODE', 'hybrid'),

    // Keep React review routes disabled until explicitly opted in.
    'auth_presentation_pilot' => env('APP_AUTH_PRESENTATION_PILOT', false),
    'auth_fields_pilot' => env('APP_AUTH_FIELDS_PILOT', false),
    'landing_pilot' => env('APP_LANDING_PILOT', false),
    'sessions_pilot' => env('APP_SESSIONS_PILOT', false),
    'preferences_pilot' => env('APP_PREFERENCES_PILOT', false),
    'react_workspace' => env('APP_REACT_WORKSPACE', true),
    'profile_pilot' => env('APP_PROFILE_PILOT', false),
    'account_password_pilot' => env('APP_ACCOUNT_PASSWORD_PILOT', false),
    'security_overview_pilot' => env('APP_SECURITY_OVERVIEW_PILOT', false),
    'dashboard_pilot' => env('APP_DASHBOARD_PILOT', false),
    'users_pilot' => env('APP_USERS_PILOT', false),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown. The
    | starter kit accepts APP_DEBUG=true only in local and testing.
    |
    */

    'debug' => env('APP_DEBUG', false) === true && in_array(env('APP_ENV'), ['local', 'testing'], true),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Appearance
    |--------------------------------------------------------------------------
    |
    | This is the default for signed-in users who have not selected their own
    | appearance. Supported values are "light", "dark", and "system". Guests
    | keep a separate browser setting.
    |
    */

    'appearance' => 'system',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
