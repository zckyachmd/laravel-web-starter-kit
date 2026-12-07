@props(['user'])

<x-composite.dialog :title="__('account.security.continue_setup')" label-id="security-native-authenticator"
    :return-url="route('account.security')" :prevent-backdrop-dismiss="true">
    <x-ui.text>{{ __('auth-factors.scan') }}</x-ui.text>
    <div class="auth-factor-qr" role="img" aria-label="{{ __('auth-factors.qr_label') }}">{!! $user->twoFactorQrCodeSvg() !!}</div>
    <details>
        <summary>{{ __('auth-factors.manual') }}</summary>
        <p><code>{{ \Laravel\Fortify\Fortify::currentEncrypter()->decrypt($user->two_factor_secret) }}</code></p>
    </details>
    <form class="auth-form" method="post" action="{{ route('two-factor.confirm') }}">
        @csrf
        <x-pages::auth.components.field field="code" :live="true" error-bag="confirmTwoFactorAuthentication" />
        <x-ui.button type="submit" size="lg">{{ __('auth-factors.totp_confirm') }}</x-ui.button>
    </form>
    <x-slot:footer>
        <form method="post" action="{{ route('two-factor.disable') }}">
            @csrf
            @method('DELETE')
            <x-ui.button type="submit" variant="outline" size="lg">{{ __('account.profile.cancel') }}</x-ui.button>
        </form>
    </x-slot:footer>
</x-composite.dialog>
