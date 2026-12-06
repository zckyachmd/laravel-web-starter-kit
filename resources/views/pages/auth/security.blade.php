<x-layouts::auth :title="__('auth-factors.title')" :description="__('auth-factors.description')" context="security"
    :passkey-client="true" :back-link="['url' => route('dashboard'), 'label' => __('auth-screens.links.back_to_dashboard')]">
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

    @if ($totp)
        <section class="auth-factor-section" aria-labelledby="totp-title">
            <x-ui.heading id="totp-title" level="2" size="subsection">{{ __('auth-factors.totp_title') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('auth-factors.totp_description') }}</x-ui.text>
            @if (! $user->two_factor_secret)
                <form method="post" action="{{ route('two-factor.enable') }}">
                    @csrf
                    <x-ui.button type="submit" variant="outline">{{ __('auth-factors.totp_enable') }}</x-ui.button>
                </form>
            @else
                @if (! $user->two_factor_confirmed_at)
                    <p>{{ __('auth-factors.scan') }}</p>
                    <div class="auth-factor-qr" role="img" aria-label="{{ __('auth-factors.qr_label') }}">{!! $user->twoFactorQrCodeSvg() !!}</div>
                    <details>
                        <summary>{{ __('auth-factors.manual') }}</summary>
                        <p><code>{{ \Laravel\Fortify\Fortify::currentEncrypter()->decrypt($user->two_factor_secret) }}</code></p>
                    </details>
                    <form class="auth-form" method="post" action="{{ route('two-factor.confirm') }}">
                        @csrf
                        <x-pages::auth.components.field field="code" :live="true" error-bag="confirmTwoFactorAuthentication" />
                        <x-ui.button type="submit">{{ __('auth-factors.totp_confirm') }}</x-ui.button>
                    </form>
                @else
                    <details>
                        <summary>{{ __('auth-factors.recovery_title') }}</summary>
                        <p>{{ __('auth-factors.recovery_description') }}</p>
                        <ul class="auth-factor-codes">
                            @foreach ($user->recoveryCodes() as $code)
                                <li><code>{{ $code }}</code></li>
                            @endforeach
                        </ul>
                        <form method="post" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                            @csrf
                            <x-ui.button type="submit" variant="outline">{{ __('auth-factors.recovery_replace') }}</x-ui.button>
                        </form>
                    </details>
                @endif
                <form method="post" action="{{ route('two-factor.disable') }}">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="outline">{{ __($user->two_factor_confirmed_at ? 'auth-factors.totp_disable' : 'auth-screens.links.cancel') }}</x-ui.button>
                </form>
            @endif
        </section>
    @endif

    @isset($passkeys)
        <section class="auth-factor-section" aria-labelledby="passkeys-title">
            <x-ui.heading id="passkeys-title" level="2" size="subsection">{{ __('auth-factors.passkey_title') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('auth-factors.passkey_description') }}</x-ui.text>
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
            <x-pages::auth.components.passkey-form mode="register" />
        </section>
    @endisset
</x-layouts::auth>
