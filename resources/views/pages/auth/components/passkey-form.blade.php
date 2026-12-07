@props(['mode', 'formId' => null, 'footerSubmit' => false])

@php($register = $mode === 'register')
<form class="auth-form" method="post" @if ($formId) id="{{ $formId }}" @endif data-passkey-form
    data-options="{{ route($register ? 'passkey.registration-options' : 'passkey.login-options') }}"
    data-submit="{{ route($register ? 'passkey.store' : 'passkey.login') }}"
    data-mode="{{ $mode }}"
    @if ($register) data-return="{{ route('account.security', absolute: false) }}#passkeys-title" @endif
    data-origin-allowed="{{ in_array(request()->getSchemeAndHttpHost(), config('passkeys.allowed_origins', []), true) ? 'true' : 'false' }}"
    data-unavailable="{{ __('auth-factors.unavailable') }}"
    data-waiting="{{ __($register ? 'auth-factors.register_waiting' : 'auth-factors.sign_in_waiting') }}"
    data-unsupported="{{ __('auth-factors.unsupported') }}"
    data-cancelled="{{ __('auth-factors.cancelled') }}"
    data-error="{{ __('auth-factors.error') }}"
    data-expired="{{ __('auth-factors.expired') }}">
    @csrf
    @if ($register)
        <div class="auth-field">
            <x-ui.label for="passkey-name">{{ __('auth-factors.passkey_name') }}</x-ui.label>
            <x-ui.input id="passkey-name" name="name" required maxlength="100" :data-passkey-name-required="__('account.passkey_setup.name_required')" :placeholder="__('auth-factors.passkey_placeholder')" />
        </div>
    @endif
    @unless ($footerSubmit)
        <x-ui.button type="submit" variant="primary" size="lg" leading-icon="shield" disabled>
            {{ __($register ? 'account.passkey_setup.continue' : 'auth-factors.sign_in_continue') }}
        </x-ui.button>
    @endunless
    <p class="auth-factor-feedback" role="status" aria-live="polite"></p>
    <noscript>{{ __('auth-factors.unsupported') }}</noscript>
</form>
