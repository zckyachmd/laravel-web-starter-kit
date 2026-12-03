<?php

namespace App\Providers;

use App\Actions\Auth\AccountCredentials;
use App\Actions\Auth\AccountPasswordBrokerManager;
use App\Actions\Auth\AccountSessionGuard;
use App\Actions\Auth\DispatchPasswordReset;
use App\Actions\Auth\EligibleAccountProvider;
use App\Actions\Auth\ResetLinkResponse;
use App\Actions\Auth\UpdateAccountProfile;
use App\Http\Controllers\Auth\UpdatePasswordController;
use App\Http\Controllers\Auth\VerifyAccountEmailController;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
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
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\PasswordController;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;
use Laravel\Fortify\Http\Responses\FailedPasswordResetResponse as InvalidResetResponse;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->extend('auth.password', fn ($manager, $app) => new AccountPasswordBrokerManager($app));
        $this->app->bind(CompletePasswordReset::class, DispatchPasswordReset::class);
        $this->app->bind(PasswordController::class, UpdatePasswordController::class);
        $this->app->bind(VerifyEmailController::class, VerifyAccountEmailController::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, ResetLinkResponse::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, ResetLinkResponse::class);
        $this->app->bind(FailedPasswordResetResponse::class, fn () => new InvalidResetResponse('passwords.token'));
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

        RateLimiter::for('login', function (Request $request): array {
            $login = $request->input('login');

            return [
                Limit::perMinute(30)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('identity:'.hash('sha256', (is_string($login) ? $login : '').'|'.$request->ip())),
            ];
        });
        RateLimiter::for('auth-write', fn (Request $request) => Limit::perMinute(6)->by($request->route()?->getName().'|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        // M02-04 supplies the production views for these named entry points.
        $pendingView = fn () => response(__('auth.view_pending'), 503);
        Fortify::loginView($pendingView);
        Fortify::registerView($pendingView);
        Fortify::requestPasswordResetLinkView($pendingView);
        Fortify::resetPasswordView($pendingView);
        Fortify::confirmPasswordView($pendingView);
        Fortify::verifyEmailView($pendingView);

        ResetPassword::toMailUsing(fn (User $user, string $token) => (new MailMessage)
            ->subject(__('auth.reset_subject'))
            ->line(__('auth.reset_description'))
            ->action(__('auth.reset_subject'), url(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false)))
            ->line(__('auth.reset_ignore')));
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
        VerifyEmail::toMailUsing(fn (User $user, string $url) => (new MailMessage)
            ->subject(__('auth.verify_subject'))
            ->line(__('auth.verify_description'))
            ->action(__('auth.verify_subject'), $url)
            ->line(__('auth.verify_ignore')));
    }
}
