@props(['removal' => null])

@php
    $copy = $removal ? 'account-security.passkeys.remove_confirm_' : 'account-security.authenticator.disable_confirm_';
    $action = $removal ? route('passkey.destroy', $removal['id']) : route('two-factor.disable');
@endphp

<x-composite.dialog :title="__($copy.'title')" label-id="confirm-factor-title"
    title-size="section" variant="confirm" data-account-security-dialog :return-url="route('account.security')"
    :prevent-backdrop-dismiss="true" aria-describedby="confirm-factor-description">
    <x-ui.text id="confirm-factor-description" tone="muted">
        {{ __($copy.'description', $removal ? ['name' => $removal['name']] : []) }}
    </x-ui.text>
    <x-pages::account.security.components.confirmation-feedback />

    <x-slot:footer>
        <x-ui.button :href="route('account.security')" variant="outline" size="lg" :data-overlay-initial="$errors->has('confirmed') ? null : 'cancel'">{{ __('account.profile.cancel') }}</x-ui.button>
        <form method="post" action="{{ $action }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="confirmed" value="1">
            <x-ui.button type="submit" variant="destructive" size="lg">
                {{ __($removal ? 'account-security.passkeys.remove' : 'account-security.authenticator.disable') }}
            </x-ui.button>
        </form>
    </x-slot:footer>
</x-composite.dialog>
