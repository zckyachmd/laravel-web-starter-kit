@props(['mode', 'formId' => null, 'footerSubmit' => false, 'confirmationAlert' => false, 'reactLogin' => false])

@php
    [$optionsRoute, $submitRoute, $label] = match ($mode) {
        'register' => ['passkey.registration-options', 'passkey.store', 'account-security.passkey_setup.continue'],
        'confirm' => ['passkey.confirm-options', 'passkey.confirm', 'auth-screens.passkey.confirm'],
        'login' => ['passkey.login-options', 'passkey.login', 'auth-screens.passkey.continue'],
    };
    $register = $mode === 'register';
@endphp
<form class="auth-form" method="post" @if ($formId) id="{{ $formId }}" @endif data-passkey-form
    data-options="{{ route($optionsRoute) }}"
    data-submit="{{ route($submitRoute) }}"
    data-mode="{{ $mode }}"
    @if ($register) data-return="{{ route('account.security', absolute: false) }}#passkeys-title" @endif
    data-origin-allowed="{{ in_array(request()->getSchemeAndHttpHost(), config('passkeys.allowed_origins', []), true) ? 'true' : 'false' }}"
    data-unavailable="{{ __('auth-screens.passkey.unavailable') }}"
    data-waiting="{{ __($register ? 'account-security.passkey_setup.waiting' : 'auth-screens.passkey.waiting') }}"
    data-unsupported="{{ __('auth-screens.passkey.unsupported') }}"
    data-cancelled="{{ __('auth-screens.passkey.cancelled') }}"
    data-error="{{ __('auth-screens.passkey.error') }}"
    data-expired="{{ __('auth-screens.passkey.expired') }}">
    @csrf
    @if ($register)
        <div class="auth-field">
            <x-ui.label for="passkey-name">{{ __('account-security.passkeys.name') }}</x-ui.label>
            <x-ui.input id="passkey-name" name="name" required maxlength="100" :data-passkey-name-required="__('account-security.passkey_setup.name_required')" :placeholder="__('account-security.passkeys.placeholder')" />
        </div>
    @endif
    @if ($mode === 'login')
        <p class="ui-alert ui-alert--danger" role="alert" data-passkey-login-error hidden></p>
    @elseif ($mode === 'confirm' && $confirmationAlert)
        <p class="ui-alert ui-alert--danger" role="alert" data-passkey-confirmation-error hidden></p>
    @endif
    @unless ($footerSubmit)
        <x-ui.button type="submit" variant="primary" size="lg" :leading-icon="$mode === 'login' ? null : 'shield'" disabled>
            @if ($mode === 'login')
                <span data-passkey-login-idle aria-hidden="true"><x-ui.icon name="shield" class="ui-button__icon" /></span>
                <span data-passkey-login-pending aria-hidden="true" hidden><x-ui.spinner decorative class="ui-button__spinner" /></span>
            @endif
            {{ __($label) }}
        </x-ui.button>
    @endunless
    <p class="auth-factor-feedback" role="status">{{ $mode === 'confirm' ? '' : __($register ? 'account-security.passkey_setup.startup' : 'auth-screens.passkey.startup') }}</p>
    @if ($mode === 'login' && $reactLogin)
        <div class="contents" data-auth-passkey-sign-in hidden></div>
        <script type="application/json" id="passkey-sign-in-data">{!! \Illuminate\Support\Js::encode(['label' => __($label)]) !!}</script>
    @endif
</form>
