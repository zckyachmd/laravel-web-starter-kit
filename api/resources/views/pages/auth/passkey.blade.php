@php($reactPasskey = ! request()->routeIs('dev.*') && config('app.react_workspace') === true)
<x-layouts::auth :title="__('auth-screens.passkey.title')" :description="__('auth-screens.passkey.description')"
    context="security" :passkey-client="! $reactPasskey" :react-intro="! request()->routeIs('dev.*') && config('app.auth_presentation_pilot') === true">
    <x-pages::auth.components.passkey-form mode="login" :react-login="$reactPasskey" />

    <div class="auth-footer" @if ($reactPasskey) data-auth-passkey-navigation-fallback @endif>
        <x-ui.button :href="route('login')" variant="back">
            {{ __('auth-screens.passkey.use_password') }}
        </x-ui.button>
    </div>

    @if ($reactPasskey)
        {{-- Subscribe first, but bind the native ceremony even if presentation fails. --}}
        @include('pages.auth.components.passkey-sign-in-handoff')
    @endif
</x-layouts::auth>
