@props(['removal' => null])

@php
    $prefix = $removal ? 'remove' : 'disable';
    $action = $removal ? route('passkey.destroy', $removal['id']) : route('two-factor.disable');
@endphp

<x-composite.dialog :title="__('auth-factors.'.$prefix.'_confirm_title')" label-id="confirm-factor-title"
    title-size="section" variant="confirm" data-account-security-dialog :return-url="route('account.security')"
    :prevent-backdrop-dismiss="true" aria-describedby="confirm-factor-description">
    <x-ui.text id="confirm-factor-description" tone="muted">
        {{ __('auth-factors.'.$prefix.'_confirm_description', $removal ? ['name' => $removal['name']] : []) }}
    </x-ui.text>
    <x-pages::account.security.components.confirmation-feedback />

    <x-slot:footer>
        <x-ui.button :href="route('account.security')" variant="outline" size="lg" :data-overlay-initial="$errors->has('confirmed') ? null : 'cancel'">{{ __('account.profile.cancel') }}</x-ui.button>
        <form method="post" action="{{ $action }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="confirmed" value="1">
            <x-ui.button type="submit" variant="destructive" size="lg">
                {{ __($removal ? 'auth-factors.passkey_remove' : 'auth-factors.totp_disable') }}
            </x-ui.button>
        </form>
    </x-slot:footer>
</x-composite.dialog>
