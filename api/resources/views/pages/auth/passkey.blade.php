@php($reactPasskey = ! request()->routeIs('dev.*') && config('app.react_workspace') === true)
<x-layouts::auth :title="__('auth-screens.passkey.title')" :description="__('auth-screens.passkey.description')"
    context="security" :passkey-client="true" :react-intro="! request()->routeIs('dev.*') && config('app.auth_presentation_pilot') === true" :react-fields="$reactPasskey">
    <x-pages::auth.components.passkey-form mode="login" :react-login="$reactPasskey" />

    <div class="auth-footer">
        <x-ui.button :href="route('login')" variant="back">
            {{ __('auth-screens.passkey.use_password') }}
        </x-ui.button>
    </div>
</x-layouts::auth>
