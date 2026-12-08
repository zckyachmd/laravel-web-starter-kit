@if ($errors->has('confirmed'))
    <x-ui.alert variant="danger" tabindex="-1" data-account-confirmation-error data-overlay-initial>
        {{ __('account-security.confirmation_failed') }}
    </x-ui.alert>
@endif
