<?php

use App\Actions\Access\SyncAccessCatalog;
use App\Http\Controllers\Account\AuthenticatorEnrollmentController;
use App\Http\Controllers\Account\AvatarController;
use App\Http\Controllers\Account\PreferencesController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\ProfileShellController;
use App\Http\Controllers\Account\UpdateProfileController;
use App\Http\Controllers\Admin\UserDirectoryController;
use App\Http\Controllers\Auth\AccountSessionsController;
use App\Http\Controllers\Auth\AuthenticationFactorsController;
use App\Http\Controllers\Auth\AuthScreenController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevAuthController;
use App\Http\Controllers\DevDesignSystemController;
use App\Http\Controllers\PublicLandingController;
use App\Http\Middleware\PrepareAuthenticationRequest;
use App\Support\ApplicationMode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

$mode = ApplicationMode::current();

if ($mode->hasPublicPages()) {
    Route::get('/', PublicLandingController::class)->name('public.home');

    if (config('app.landing_pilot') === true) {
        Route::get('/landing/pilot', PublicLandingController::class)->name('public.home.pilot');
    }
} else {
    Route::get('/', fn (Request $request) => redirect()->route($request->user() === null ? 'login' : 'dashboard'));
}

if (! $mode->hasAccountAccess()) {
    return;
}

if ($mode->hasPublicPages()) {
    Route::get('/sign-in', fn () => Route::has('login')
        ? redirect()->route('login')
        : response()->view('pages.public.sign-in.index', [], 503))->name('public.sign-in');
}

if (app()->environment(['local', 'testing'])) {
    Route::get('/__dev/auth/{screen?}', DevAuthController::class)->name('dev.auth');

    Route::get('/__dev/workspace', [DevDesignSystemController::class, 'dashboard'])->name('dev.workspace');
    Route::get('/__dev/workspace/listings', [DevDesignSystemController::class, 'index'])->name('dev.workspace.listings');
    Route::post('/__dev/workspace/listings', [DevDesignSystemController::class, 'store'])->name('dev.workspace.listing-action');
    Route::get('/__dev/workspace/help', [DevDesignSystemController::class, 'help'])->name('dev.workspace.help');

    Route::get('/__dev/design-system', [DevDesignSystemController::class, 'index'])->name('dev.design-system');
    Route::post('/__dev/design-system', [DevDesignSystemController::class, 'store'])->name('dev.design-system.listing-action');
}

if (Features::enabled(Features::passkeys())) {
    Route::view('/login/passkey', 'pages.auth.passkey')
        ->middleware('guest')
        ->name('login.passkey');
}

if (Features::enabled(Features::twoFactorAuthentication())) {
    Route::post('/two-factor-challenge/cancel', function (Request $request) {
        $request->session()->forget(['login.id', 'login.remember', 'auth.factor_challenge', 'url.intended']);
        $request->session()->regenerate();

        return redirect()->route('login');
    })->middleware('guest')->name('two-factor.cancel');
}

$verified = Features::enabled(Features::emailVerification()) ? ['verified'] : [];
$adminAccess = ['auth', ...$verified, 'can:'.SyncAccessCatalog::ADMIN_ACCESS];
$directoryAccess = 'can:'.SyncAccessCatalog::USER_DIRECTORY;

Route::middleware(['auth', ...$verified])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/help', [DashboardController::class, 'help'])->name('dashboard.help');
});

Route::prefix('admin')->name('admin.')->middleware($adminAccess)->group(function () use ($directoryAccess): void {
    Route::get('/', fn () => abort(404))->name('index');
    Route::middleware($directoryAccess)->group(function (): void {
        Route::get('/users', [UserDirectoryController::class, config('app.react_workspace') === true ? 'reactIndex' : 'index'])
            ->name('users.index');
        Route::get('/users/{user}', [UserDirectoryController::class, config('app.react_workspace') === true ? 'reactDetail' : 'show'])
            ->whereUuid('user')->name('users.show');
    });
});

Route::middleware([...$adminAccess, $directoryAccess])->group(function (): void {
    Route::get('/api/v1/users', [UserDirectoryController::class, 'json'])->name('api.v1.users.index');
    Route::get('/api/v1/users/{user}', [UserDirectoryController::class, 'jsonDetail'])->whereUuid('user')->name('api.v1.users.show');
});

if (config('app.react_workspace') === true || config('app.profile_pilot') === true) {
    Route::get('/api/v1/account/profile', [ProfileController::class, 'json'])
        ->middleware(['auth', ...$verified])->name('api.v1.account.profile');
    Route::post('/api/v1/account/avatar', [AvatarController::class, 'store'])
        ->middleware([PrepareAuthenticationRequest::class, 'auth:web', ...$verified, 'throttle:auth-write'])->name('api.v1.account.avatar.store');
    Route::delete('/api/v1/account/avatar', [AvatarController::class, 'remove'])
        ->middleware([PrepareAuthenticationRequest::class, 'auth:web', ...$verified, 'throttle:auth-write'])->name('api.v1.account.avatar.remove');

    if (Features::enabled(Features::updateProfileInformation())) {
        Route::patch('/api/v1/account/profile', UpdateProfileController::class)
            ->middleware([PrepareAuthenticationRequest::class, 'auth:web', ...$verified, 'throttle:auth-write'])
            ->name('api.v1.account.profile.update');
    }
}

if (config('app.react_workspace') === true || config('app.profile_pilot') === true || config('app.preferences_pilot') === true) {
    Route::get('/api/v1/account/profile-shell', ProfileShellController::class)
        ->middleware(['auth', ...$verified])->name('api.v1.account.profile-shell');
}

if (config('app.react_workspace') === true || config('app.preferences_pilot') === true) {
    Route::get('/api/v1/account/preferences', [PreferencesController::class, 'json'])
        ->middleware(['auth', ...$verified])->name('api.v1.account.preferences');
    Route::put('/api/v1/account/preferences', [PreferencesController::class, 'updateJson'])
        ->middleware([PrepareAuthenticationRequest::class, 'auth:web', ...$verified, 'throttle:auth-write'])->name('api.v1.account.preferences.update');
}

$totp = Features::enabled(Features::twoFactorAuthentication());
$passkeys = Features::enabled(Features::passkeys());
$deviceSessions = config('session.driver') === 'database';

if ($totp || $passkeys || $deviceSessions || Features::enabled(Features::updatePasswords())) {
    $securityMiddleware = $totp || $passkeys ? ['password.confirm'] : [];

    Route::get('/account/security', AuthenticationFactorsController::class)
        ->middleware(['auth', ...$verified, ...$securityMiddleware])
        ->name('account.security');

    if (config('app.react_workspace') === true || config('app.security_overview_pilot') === true) {
        Route::get('/api/v1/account/security', [AuthenticationFactorsController::class, 'summary'])
            ->middleware(['auth', ...$verified, ...$securityMiddleware])
            ->name('api.v1.account.security');
    }

    if (($totp || $passkeys) && config('app.react_workspace') === true) {
        Route::get('/api/v1/account/security/confirmation', [AuthenticationFactorsController::class, 'factorConfirmation'])
            ->middleware(['auth', ...$verified, 'password.confirm'])
            ->name('api.v1.account.security.confirmation');
    }

    if (config('app.security_overview_pilot') === true) {
        Route::get('/account/security/pilot', AuthenticationFactorsController::class)
            ->middleware(['auth', ...$verified, ...$securityMiddleware])
            ->name('account.security.pilot');
    }
}

if ($totp && config('app.react_workspace') === true) {
    Route::prefix('api/v1/account/security/authenticator')->name('api.v1.account.security.authenticator.')
        ->middleware(['auth', ...$verified, 'password.confirm', 'throttle:auth-write'])->group(function (): void {
            Route::post('/state', [AuthenticatorEnrollmentController::class, 'state'])->name('state');
            Route::post('/verify', [AuthenticatorEnrollmentController::class, 'verify'])->name('verify');
            Route::post('/activate', [AuthenticatorEnrollmentController::class, 'activate'])->name('activate');
            Route::post('/cancel', [AuthenticatorEnrollmentController::class, 'cancel'])->name('cancel');
        });

    Route::prefix('api/v1/account/security/recovery')->name('api.v1.account.security.recovery.')
        ->middleware(['auth', ...$verified, 'password.confirm', 'throttle:auth-write'])->group(function (): void {
            Route::post('/reveal', [AuthenticationFactorsController::class, 'revealRecovery'])->name('reveal');
            Route::post('/replace', [AuthenticationFactorsController::class, 'replaceRecovery'])->name('replace');
        });
}

if ($deviceSessions && config('app.react_workspace') === true) {
    Route::prefix('api/v1/account/security/sessions')->name('api.v1.account.sessions.')
        ->middleware(['auth', ...$verified])->group(function (): void {
            Route::get('/', [AccountSessionsController::class, 'json'])->name('index');
            Route::get('/confirm', [AccountSessionsController::class, 'json'])
                ->middleware('password.confirm')->name('confirm');
            Route::delete('/', [AccountSessionsController::class, 'destroy'])
                ->middleware(['password.confirm', 'throttle:auth-write'])->name('destroy');
        });
}

Route::prefix('account')->name('account.')->middleware(['auth', ...$verified])->group(function () use ($totp, $deviceSessions): void {
    $react = config('app.react_workspace') === true;

    Route::redirect('/', '/account/profile')->name('index');
    ($react ? Route::view('/profile', 'pages.workspace-react') : Route::get('/profile', [ProfileController::class, 'show']))
        ->name('profile.show');
    if (config('app.profile_pilot') === true) {
        Route::get('/profile/pilot', [ProfileController::class, 'show'])->name('profile.pilot');
        Route::view('/profile/react', 'pages.workspace-react')->name('profile.react');
    }
    ($react ? Route::view('/profile/photo/edit', 'pages.workspace-react') : Route::get('/profile/photo/edit', [ProfileController::class, 'show']))
        ->name('avatar.edit');
    Route::get('/profile/photo/{version}', [AvatarController::class, 'show'])->whereUuid('version')->name('avatar.show');
    Route::put('/profile/photo', [AvatarController::class, 'update'])->middleware('throttle:auth-write')->name('avatar.update');
    Route::delete('/profile/photo', [AvatarController::class, 'destroy'])->middleware('throttle:auth-write')->name('avatar.destroy');
    ($react ? Route::view('/preferences', 'pages.workspace-react') : Route::get('/preferences', [PreferencesController::class, 'edit']))
        ->name('preferences.edit');
    if (config('app.preferences_pilot') === true) {
        Route::get('/preferences/pilot', [PreferencesController::class, 'edit'])->name('preferences.pilot');
        Route::view('/preferences/react', 'pages.workspace-react')->name('preferences.react');
    }
    Route::put('/preferences', [PreferencesController::class, 'update'])->name('preferences.update');
    Route::delete('/preferences', [PreferencesController::class, 'reset'])->name('preferences.reset');
    // The verification screen can change appearance, but not read or change general account preferences.
    Route::patch('/preferences/appearance', [PreferencesController::class, 'updateAppearance'])
        ->withoutMiddleware('verified')->name('preferences.appearance.update');

    if (Features::enabled(Features::updateProfileInformation())) {
        Route::get('/profile/edit', [ProfileController::class, 'edit'])
            ->name('profile.edit');
        if (config('app.profile_pilot') === true) {
            Route::get('/profile/pilot/edit', [ProfileController::class, 'edit'])->name('profile.pilot.edit');
        }
    }

    if ($deviceSessions) {
        Route::get('/security/sessions', [AccountSessionsController::class, 'index'])
            ->name('security.sessions');
        if (config('app.sessions_pilot') === true) {
            Route::get('/security/sessions/pilot', [AccountSessionsController::class, 'index'])
                ->name('security.sessions.pilot');
        }
        Route::get('/security/sessions/confirm', [AccountSessionsController::class, 'confirm'])
            ->middleware('password.confirm')->name('security.sessions.confirm');
        Route::delete('/security/sessions', [AccountSessionsController::class, 'destroy'])
            ->middleware(['password.confirm', 'throttle:auth-write'])->name('security.sessions.destroy');
    }

    if ($totp) {
        Route::prefix('security')->name('security.')->middleware('password.confirm')->group(function (): void {
            Route::get('/authenticator/disable', [AuthenticationFactorsController::class, 'confirmAuthenticatorDisable'])
                ->name('totp.disable.confirm');
            Route::get('/authenticator/setup', [AuthenticatorEnrollmentController::class, 'show'])
                ->name('totp.setup');
            Route::post('/authenticator/setup', [AuthenticatorEnrollmentController::class, 'begin'])
                ->middleware('throttle:auth-write')->name('totp.begin');
            Route::post('/authenticator/verify', [AuthenticatorEnrollmentController::class, 'verify'])
                ->middleware('throttle:auth-write')->name('totp.verify');
            Route::post('/authenticator/activate', [AuthenticatorEnrollmentController::class, 'activate'])
                ->middleware('throttle:auth-write')->name('totp.activate');
            Route::post('/authenticator/cancel', [AuthenticatorEnrollmentController::class, 'cancel'])
                ->middleware('throttle:auth-write')->name('totp.cancel');
            Route::get('/recovery-codes', [AuthenticationFactorsController::class, 'showRecovery'])
                ->name('recovery');
            Route::post('/recovery-codes/reveal', [AuthenticationFactorsController::class, 'revealRecovery'])
                ->middleware('throttle:auth-write')->name('recovery.reveal');
            Route::get('/recovery-codes/replace', [AuthenticationFactorsController::class, 'confirmRecoveryReplacement'])
                ->name('recovery.confirm');
            Route::post('/recovery-codes/replace', [AuthenticationFactorsController::class, 'replaceRecovery'])
                ->middleware('throttle:auth-write')->name('recovery.replace');
        });
    }

    if (Features::enabled(Features::passkeys())) {
        Route::get('/security/passkeys/new', [AuthenticationFactorsController::class, 'showPasskeySetup'])
            ->middleware('password.confirm')
            ->name('security.passkeys.create');
        Route::get('/security/passkeys/{passkeyId}/remove', [AuthenticationFactorsController::class, 'confirmPasskeyRemoval'])
            ->whereNumber('passkeyId')->middleware('password.confirm')
            ->name('security.passkeys.remove.confirm');
        Route::patch('/security/passkeys/{passkeyId}', [AuthenticationFactorsController::class, 'renamePasskey'])
            ->whereNumber('passkeyId')
            ->middleware(['password.confirm', 'throttle:auth-write'])
            ->name('security.passkeys.update');
    }

    if (Features::enabled(Features::updatePasswords())) {
        if ($react) {
            Route::view('/password', 'pages.workspace-react')->name('password.edit');
        } else {
            Route::get('/password', AuthScreenController::class)
                ->defaults('screen', 'update-password')
                ->name('password.edit');
        }

        if (config('app.account_password_pilot') === true) {
            Route::get('/password/pilot', AuthScreenController::class)
                ->defaults('screen', 'update-password')
                ->name('password.pilot');
        }
    }
});
