<x-pages::account.components.layout tab="security" :page-assets="[
    'resources/css/layouts/auth.css',
    ...($passkeys !== null || $wizard !== null ? ['resources/js/pages/auth/factors.js'] : []),
    'resources/css/pages/account/authenticator.css',
    ...($codes !== null || $wizard !== null ? ['resources/js/pages/account/recovery-codes.js'] : []),
]">
    @php($status = session('status'))
    @if (is_string($status) && \Illuminate\Support\Facades\Lang::has('auth-factors.status.'.$status))
        <x-ui.alert>{{ __('auth-factors.status.'.$status) }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert variant="danger">
            @foreach ($errors->all() as $error)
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
                        <form method="post" action="{{ route('two-factor.disable') }}">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="ghost" size="lg">{{ __('auth-factors.totp_disable') }}</x-ui.button>
                        </form>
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
                <ul class="auth-factor-passkeys">
                    @foreach ($passkeys as $passkey)
                        <li>
                            <span>{{ $passkey->name }}</span>
                            <form method="post" action="{{ route('passkey.destroy', $passkey) }}">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="outline" size="sm" :aria-label="__('auth-factors.passkey_remove_named', ['name' => $passkey->name])">{{ __('auth-factors.passkey_remove') }}</x-ui.button>
                            </form>
                            @php($renameErrors = $errors->getBag('renamePasskey'.$passkey->id))
                            <details class="auth-factor-rename" @if ($renameErrors->any()) open @endif>
                                <summary class="auth-text-link" aria-label="{{ __('auth-factors.passkey_rename_named', ['name' => $passkey->name]) }}">
                                    {{ __('auth-factors.passkey_rename') }}
                                </summary>
                                <form class="auth-form" method="post" action="{{ route('account.security.passkeys.update', $passkey) }}">
                                    @csrf
                                    @method('PATCH')
                                    <div class="auth-field">
                                        <x-ui.label :for="'passkey-label-'.$passkey->id">{{ __('auth-factors.passkey_name') }}</x-ui.label>
                                        <x-ui.input :id="'passkey-label-'.$passkey->id" name="name" required maxlength="100"
                                            :value="$renameErrors->any() && is_string(old('name')) ? old('name') : $passkey->name"
                                            :error="$renameErrors->first('name')" />
                                        @if ($renameErrors->any())
                                            <x-ui.text :id="'passkey-label-error-'.$passkey->id">{{ $renameErrors->first('name') }}</x-ui.text>
                                        @endif
                                    </div>
                                    <x-ui.button type="submit" size="sm">{{ __('auth-factors.passkey_save_name') }}</x-ui.button>
                                </form>
                            </details>
                        </li>
                    @endforeach
                </ul>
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
    @elseif ($overlay === 'recovery' || $overlay === 'replace-recovery')
        <x-pages::account.security.components.recovery-dialog :$overlay :$codes :$rotated />
    @endif
</x-pages::account.components.layout>
