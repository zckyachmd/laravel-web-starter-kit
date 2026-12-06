<x-layouts::auth :title="__('auth-factors.passkey_login')" :description="__('auth-factors.sign_in_description')"
    context="security" :passkey-client="true">
    <x-pages::auth.components.passkey-form mode="login" />

    <div class="auth-footer">
        <x-ui.button :href="route('login')" variant="link" leading-icon="chevron-left">
            {{ __('auth-factors.use_password') }}
        </x-ui.button>
    </div>
</x-layouts::auth>
