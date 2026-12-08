<x-composite.dialog :title="__('account-security.passkey_setup.title')" title-size="section" size="lg" label-id="account-passkey-setup-title"
    :return-url="route('account.security')" :prevent-backdrop-dismiss="true" :focus-title="true" data-account-security-dialog data-account-passkey-wizard>
    <div class="grid gap-group">
        <x-ui.text tone="muted">{{ __('account-security.passkey_setup.description') }}</x-ui.text>
        <x-pages::auth.components.passkey-form mode="register"
            form-id="account-passkey-registration"
            :footer-submit="true" />
        <x-ui.text size="sm" tone="muted">{{ __('account-security.passkey_setup.fallback') }}</x-ui.text>
    </div>
    <x-slot:footer>
        <x-ui.button :href="route('account.security')" variant="outline" size="lg" data-passkey-cancel>{{ __('account.profile.cancel') }}</x-ui.button>
        <x-ui.button form="account-passkey-registration" type="submit" size="lg" data-passkey-submit disabled>{{ __('account-security.passkey_setup.continue') }}</x-ui.button>
    </x-slot:footer>
</x-composite.dialog>
