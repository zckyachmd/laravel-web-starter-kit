@props(['mode'])

@php($register = $mode === 'register')
<form class="auth-form" method="post" data-passkey-form
    data-options="{{ route($register ? 'passkey.registration-options' : 'passkey.login-options') }}"
    data-submit="{{ route($register ? 'passkey.store' : 'passkey.login') }}"
    data-mode="{{ $mode }}"
    data-unsupported="{{ __('auth-factors.unsupported') }}"
    data-cancelled="{{ __('auth-factors.cancelled') }}"
    data-error="{{ __('auth-factors.error') }}"
    data-expired="{{ __('auth-factors.expired') }}">
    @csrf
    @if ($register)
        <div class="auth-field">
            <x-ui.label for="passkey-name">{{ __('auth-factors.passkey_name') }}</x-ui.label>
            <x-ui.input id="passkey-name" name="name" required maxlength="100" :placeholder="__('auth-factors.passkey_placeholder')" />
        </div>
    @endif
    <x-ui.button type="submit" variant="outline" leading-icon="shield" disabled>
        {{ __($register ? 'auth-factors.passkey_add' : 'auth-factors.passkey_login') }}
    </x-ui.button>
    <p class="auth-factor-feedback" role="status" aria-live="polite"></p>
    <noscript>{{ __('auth-factors.unsupported') }}</noscript>
</form>
