<?php

namespace App\Providers;

use App\Actions\Auth\AccountCredentials;
use App\Actions\Auth\AccountPasswordBrokerManager;
use App\Actions\Auth\AccountSessionGuard;
use App\Actions\Auth\ChallengeFailureResponse;
use App\Actions\Auth\DispatchPasswordReset;
use App\Actions\Auth\EligibleAccountProvider;
use App\Actions\Auth\InvalidResetResponse;
use App\Actions\Auth\ResetLinkResponse;
use App\Actions\Auth\UpdateAccountProfile;
use App\Http\Controllers\Auth\AuthScreenController;
use App\Http\Controllers\Auth\UpdatePasswordController;
use App\Http\Controllers\Auth\VerifyAccountEmailController;
use App\Models\User;
use App\Support\ApplicationMode;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\CompletePasswordReset;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\PasswordController;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Events\PasskeyRegistered;
use Laravel\Passkeys\Passkeys;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::$registersRoutes = ApplicationMode::current()->hasAccountAccess();

        $this->app->extend('auth.password', fn ($manager, $app) => new AccountPasswordBrokerManager($app));
        $this->app->bind(CompletePasswordReset::class, DispatchPasswordReset::class);
        $this->app->bind(PasswordController::class, UpdatePasswordController::class);
        $this->app->bind(VerifyEmailController::class, VerifyAccountEmailController::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, ResetLinkResponse::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, ResetLinkResponse::class);
        $this->app->bind(FailedPasswordResetResponse::class, InvalidResetResponse::class);
        $this->app->bind(FailedTwoFactorLoginResponse::class, ChallengeFailureResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(AccountCredentials::class);
        Fortify::resetUserPasswordsUsing(AccountCredentials::class);
        Fortify::updateUserPasswordsUsing(AccountCredentials::class);
        Fortify::updateUserProfileInformationUsing(UpdateAccountProfile::class);

        Auth::provider('eligible-account', fn ($app, array $config) => new EligibleAccountProvider($app['hash'], $config['model']));

        Auth::extend('account-session', function ($app, string $name, array $config): AccountSessionGuard {
            $guard = new AccountSessionGuard(
                $name,
                $app['auth']->createUserProvider($config['provider']),
                $app['session.store'],
                rehashOnLogin: $app['config']->get('hashing.rehash_on_login', true),
                timeboxDuration: $app['config']->get('auth.timebox_duration', 200000),
                hashKey: $app['config']->get('app.key'),
            );
            $guard->setCookieJar($app['cookie']);
            $guard->setDispatcher($app['events']);
            $guard->setRequest($app->refresh('request', $guard, 'setRequest'));
            if (isset($config['remember'])) {
                $guard->setRememberDuration($config['remember']);
            }

            return $guard;
        });

        Fortify::authenticateUsing(function (Request $request): ?User {
            $login = $request->input('login');
            $password = $request->input('password');

            if (! is_string($login) || strlen($login) > 254 || ! is_string($password) ||
                strlen($password) > 72 || str_contains($password, "\0")) {
                return null;
            }

            $field = str_contains($login, '@') ? 'email' : 'username';
            $user = Auth::guard('web')->getProvider()->retrieveByCredentials([$field => $login]);

            return $user instanceof User && Hash::check($password, $user->password) ? $user : null;
        });

        Fortify::confirmPasswordsUsing(fn (User $user, ?string $password): bool => $password !== null && strlen($password) <= 72 && ! str_contains($password, "\0")
                && Hash::check($password, $user->password));

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard !== 'web' || ! $event->user instanceof User || ! request()->hasSession()) {
                return;
            }

            request()->session()->put('auth.version', $event->user->auth_version);
            User::query()->whereKey($event->user->getKey())
                ->where('auth_version', $event->user->auth_version)
                ->where('is_active', true)
                ->update(['last_login_at' => now()]);
        });

        Passkeys::authorizeLoginUsing(static fn (Request $request, PasskeyUser $user): bool => $user instanceof User && $user->is_active);

        Event::listen(PasskeyRegistered::class, static function (): void {
            $request = request();

            if ($request->routeIs('passkey.store') && $request->hasSession()) {
                $request->session()->flash('status', 'passkey-registered');
            }
        });

        Event::listen(TwoFactorAuthenticationChallenged::class, static function (TwoFactorAuthenticationChallenged $event): void {
            /** @var User $user */
            $user = $event->user;
            request()->session()->regenerate();
            request()->session()->put('auth.factor_challenge', [
                'version' => $user->auth_version,
                'secret' => hash('sha256', (string) $user->two_factor_secret),
                'expires' => now()->addMinutes(5)->timestamp,
            ]);
        });

        RateLimiter::for('auth-factor', static fn (Request $request): array => [
            Limit::perMinute(24)->by('factor:ip:'.$request->ip()),
            Limit::perMinute(6)->by('factor:identity:'.($request->session()->get('login.id') ?? $request->user()?->getAuthIdentifier() ?? $request->ip())),
        ]);

        RateLimiter::for('login', function (Request $request): array {
            $login = $request->input('login');

            return [
                Limit::perMinute(30)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('identity:'.hash('sha256', (is_string($login) ? $login : '').'|'.$request->ip())),
            ];
        });
        RateLimiter::for('auth-write', function (Request $request): Limit {
            $action = match ($request->route()?->getName()) {
                'api.v1.account.profile.update' => 'user-profile-information.update',
                'api.v1.account.security.authenticator.verify' => 'account.security.totp.verify',
                'api.v1.account.security.authenticator.activate' => 'account.security.totp.activate',
                'api.v1.account.security.authenticator.cancel' => 'account.security.totp.cancel',
                default => $request->route()?->getName(),
            };

            $attempts = $action === 'api.v1.account.security.authenticator.state' ? 20 : 6;

            return Limit::perMinute($attempts)->by($action.'|'.($request->user()?->getAuthIdentifier() ?? $request->ip()));
        });

        $authView = static fn (string $screen): \Closure => static fn (Request $request): View => app(AuthScreenController::class)($request, $screen);
        Fortify::loginView($authView('login'));
        Fortify::registerView($authView('register'));
        Fortify::requestPasswordResetLinkView($authView('forgot-password'));
        Fortify::resetPasswordView($authView('reset-password'));
        Fortify::confirmPasswordView($authView('confirm-password'));
        Fortify::verifyEmailView($authView('verify-email'));
        Fortify::twoFactorChallengeView($authView('two-factor'));

        ResetPassword::toMailUsing(fn (User $user, string $token): MailMessage => self::accountNotice(
            'reset',
            route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]),
        ));
        VerifyEmail::createUrlUsing(fn (User $user) => URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(config('auth.verification.expire', 60)),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
                'account' => $user->uuid,
                'generation' => $user->auth_version,
            ],
        ));
        VerifyEmail::toMailUsing(fn (User $user, string $url): MailMessage => self::accountNotice('verify', $url));
    }

    private static function accountNotice(string $kind, string $url): MailMessage
    {
        $subject = __('auth.'.$kind.'_subject');
        $description = __('auth.'.$kind.'_description');
        $ignore = __('auth.'.$kind.'_ignore');

        return (new MailMessage)
            ->subject($subject)
            ->action($subject, $url)
            ->markdown('mail.account-notice', [
                'heading' => $subject,
                'messageText' => $description,
                'ignoreText' => $ignore,
                'actionLabel' => $subject,
                'actionUrl' => $url,
            ]);
    }
}
