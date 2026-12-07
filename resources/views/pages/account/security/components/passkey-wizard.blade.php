<x-composite.dialog :title="__('account.passkey_setup.title')" title-size="section" size="lg" label-id="account-passkey-setup-title"
    :return-url="route('account.security')" :prevent-backdrop-dismiss="true" data-account-security-dialog data-account-passkey-wizard>
    <div data-passkey-guide>
        <div class="grid gap-group">
            <x-ui.text tone="muted">{{ __('account.passkey_setup.description') }}</x-ui.text>
            <x-pages::auth.components.passkey-form mode="register"
                form-id="account-passkey-registration"
                :footer-submit="true" />
            <x-ui.text size="sm" tone="muted">{{ __('account.passkey_setup.fallback') }}</x-ui.text>
        </div>
    </div>
    <div data-passkey-success hidden>
        <div class="grid gap-action">
            <x-ui.heading level="3" size="subsection" tabindex="-1" data-passkey-success-heading>{{ __('account.passkey_setup.success') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('account.passkey_setup.success_description') }}</x-ui.text>
            <x-ui.text data-passkey-success-name class="break-all font-semibold"></x-ui.text>
        </div>
    </div>
    <x-slot:footer>
        <x-ui.button :href="route('account.security')" variant="outline" size="lg" data-passkey-cancel>{{ __('account.profile.cancel') }}</x-ui.button>
        <x-ui.button form="account-passkey-registration" type="submit" size="lg" data-passkey-submit disabled>{{ __('account.passkey_setup.continue') }}</x-ui.button>
        <x-ui.button :href="route('account.security')" size="lg" data-passkey-done hidden>{{ __('account.passkey_setup.done') }}</x-ui.button>
    </x-slot:footer>
</x-composite.dialog>
