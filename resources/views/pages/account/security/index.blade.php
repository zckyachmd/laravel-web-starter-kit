@php
    $status = session('status');
    $isConfirmation = in_array($overlay, ['remove-passkey', 'disable-authenticator', 'replace-recovery'], true);
    $pageErrors = $isConfirmation
        ? array_merge(...array_values(array_diff_key($errors->getMessages(), ['confirmed' => true])))
        : $errors->all();
@endphp

<x-pages::account.components.layout tab="security" :page-assets="[
    'resources/css/layouts/auth.css',
    ...($passkeys !== null || $wizard !== null ? ['resources/js/pages/auth/factors.js'] : []),
    'resources/css/pages/account/authenticator.css',
    ...($codes !== null || $wizard !== null ? ['resources/js/pages/account/recovery-codes.js'] : []),
]">
    @if (in_array($status, ['passkey-renamed', 'passkey-registered', 'passkey-deleted', 'two-factor-authentication-disabled'], true))
        <x-composite.toast density="compact" variant="success" icon="circle-check" position="bottom-right" :duration="5000"
            :title="__('auth-factors.status.'.$status)" />
    @elseif (is_string($status) && \Illuminate\Support\Facades\Lang::has('auth-factors.status.'.$status))
        <x-ui.alert>{{ __('auth-factors.status.'.$status) }}</x-ui.alert>
    @endif

    @if ($pageErrors !== [])
        <x-ui.alert variant="danger">
            @foreach ($pageErrors as $error)
                <p>{{ $error }}</p>
            @endforeach
        </x-ui.alert>
    @endif

    @if (Route::has('account.password.edit'))
        <x-composite.card>
            <div class="flex flex-wrap items-center justify-between gap-group">
                <div class="account-security-feature">
                    <span class="account-security-feature__icon"><x-ui.icon name="lock" /></span>
                    <div class="grid min-w-0 gap-field">
                        <x-ui.heading level="2" size="subsection">{{ __('auth-screens.fields.password') }}</x-ui.heading>
                        <x-ui.text tone="muted" size="sm">{{ __('auth-screens.screens.update-password.description') }}</x-ui.text>
                    </div>
                </div>
                <x-ui.button :href="route('account.password.edit')" variant="outline" size="lg">{{ __('auth-screens.screens.update-password.title') }}</x-ui.button>
            </div>
        </x-composite.card>
    @endif

    @if ($totp)
        <x-composite.card aria-labelledby="totp-title" data-account-totp>
            <div class="flex flex-wrap items-center justify-between gap-group">
                <div class="account-security-feature">
                    <span class="account-security-feature__icon"><x-ui.icon name="shield" /></span>
                    <div class="grid min-w-0 gap-field">
                        <x-ui.heading id="totp-title" level="2" size="subsection">{{ __('auth-factors.totp_title') }}</x-ui.heading>
                        <x-ui.text tone="muted" size="sm">{{ __('auth-factors.totp_description') }}</x-ui.text>
                    </div>
                </div>
                @if ($user->two_factor_confirmed_at)
                    <x-ui.badge variant="success">{{ __('account.security.active') }}</x-ui.badge>
                @else
                    <form method="post" action="{{ route('account.security.totp.begin') }}">
                        @csrf
                        <x-ui.button type="submit" variant="outline" size="lg">{{ __('auth-factors.totp_enable') }}</x-ui.button>
                    </form>
                @endif
            </div>
            @if ($user->two_factor_confirmed_at)
                <div class="flex flex-wrap items-center justify-between gap-group border-t border-border pt-group">
                    <div class="grid gap-field">
                        <x-ui.heading level="3" size="label">{{ __('auth-factors.recovery_title') }}</x-ui.heading>
                        <x-ui.text tone="muted" size="sm">{{ __('account.security.recovery_description') }}</x-ui.text>
                    </div>
                    <div class="flex flex-wrap gap-action">
                        <x-ui.button :href="route('account.security.recovery')" variant="outline" size="lg">{{ __('account.security.recovery_open') }}</x-ui.button>
                        <x-ui.button :href="route('account.security.totp.disable.confirm')" variant="ghost" size="lg">{{ __('auth-factors.totp_disable') }}</x-ui.button>
                    </div>
                </div>
            @endif
        </x-composite.card>
    @endif

    @isset($passkeys)
        <x-composite.card aria-labelledby="passkeys-title">
            <div class="flex flex-wrap items-center justify-between gap-group">
                <div class="account-security-feature">
                    <span class="account-security-feature__icon"><x-ui.icon name="key" /></span>
                    <div class="grid min-w-0 gap-field">
                        <x-ui.heading id="passkeys-title" level="2" size="subsection">{{ __('auth-factors.passkey_title') }}</x-ui.heading>
                        <x-ui.text tone="muted" size="sm">{{ __('auth-factors.passkey_description') }}</x-ui.text>
                    </div>
                </div>
                <x-ui.button :href="route('account.security.passkeys.create')" size="lg">{{ __('auth-factors.passkey_add') }}</x-ui.button>
            </div>
            @if ($passkeys->isNotEmpty())
                <ul class="account-passkey-list" role="list">
                    @foreach ($passkeys as $passkey)
                        <x-pages::account.security.components.passkey-row :$passkey
                            :timezone="$user->preferences?->timezone ?? \App\Support\AccountPreferences::defaultTimezone()" />
                    @endforeach
                </ul>
            @else
                <x-ui.text tone="muted" size="sm">{{ __('auth-factors.passkey_empty') }}</x-ui.text>
            @endif
        </x-composite.card>
    @endisset

    @if (Route::has('account.security.sessions'))
        <x-composite.card aria-labelledby="account-device-sessions-title">
            <div class="flex flex-wrap items-center justify-between gap-group">
                <div class="account-security-feature">
                    <span class="account-security-feature__icon"><x-ui.icon name="monitor" /></span>
                    <div class="grid min-w-0 gap-field">
                        <x-ui.heading id="account-device-sessions-title" level="2" size="subsection">{{ __('account.sessions.title') }}</x-ui.heading>
                        <x-ui.text tone="muted" size="sm">{{ __('account.sessions.description') }}</x-ui.text>
                    </div>
                </div>
                <x-ui.button :href="route('account.security.sessions')" variant="outline" size="lg">{{ __('account.sessions.manage') }}</x-ui.button>
            </div>
        </x-composite.card>
    @endif

    @if ($overlay === 'enrollment' && $wizard)
        <x-pages::account.security.components.authenticator-wizard :$wizard />
    @elseif ($overlay === 'passkey-setup' && $passkeys !== null)
        <x-pages::account.security.components.passkey-wizard />
    @elseif ($overlay === 'disable-authenticator' || ($overlay === 'remove-passkey' && $removal))
        <x-pages::account.security.components.factor-removal :$removal />
    @elseif ($overlay === 'recovery' || $overlay === 'replace-recovery')
        <x-pages::account.security.components.recovery-dialog :$overlay :$codes :$rotated />
    @endif
</x-pages::account.components.layout>
