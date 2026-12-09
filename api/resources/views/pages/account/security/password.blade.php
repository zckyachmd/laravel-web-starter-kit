@php
    $copy = 'auth-screens.screens.update-password';
    $fieldMessages = array_intersect_key($errors->getMessages(), array_flip(['current_password', 'password', 'password_confirmation']));
    $formMessages = array_diff_key($errors->getMessages(), $fieldMessages);
    $passwordPilot = request()->routeIs('account.password.pilot');
    $pageAssets = ['resources/css/layouts/auth.css'];
    if ($passwordPilot) {
        $pageAssets[] = 'resources/js/react-users-pilot.js';
    }
@endphp

<x-pages::account.components.layout tab="security" :page-assets="$pageAssets">
    <x-composite.card class="grid gap-group">
        <header class="grid gap-field" @if ($passwordPilot) data-password-pilot-fallback="intro" @endif>
            <x-ui.heading level="2" size="section">{{ __($copy.'.title') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __($copy.'.description') }}</x-ui.text>
        </header>
        @if ($passwordPilot)
            <div data-account-password-pilot="intro" hidden></div>
        @endif

        @if ($status)
            <x-composite.toast density="compact" variant="success" icon="circle-check" position="bottom-right" :duration="5000" :title="$status" />
        @endif
        @if (count($fieldMessages) > 1 || $formMessages !== [])
            <x-ui.alert variant="danger">{{ __('auth-screens.messages.form_error') }}</x-ui.alert>
        @endif

        <form class="auth-form w-full max-w-xl" method="post" action="{{ $action }}">
            @csrf
            @method($method)
            @foreach ($fields as $field)
                <x-pages::auth.components.field :$field :live="true" inline-error-first />
            @endforeach
            <div class="account-password-actions" @if ($passwordPilot) data-password-pilot-fallback="actions" @endif>
                <x-ui.button :href="route('account.security')" variant="outline" size="lg">{{ __('account.profile.cancel') }}</x-ui.button>
                <x-ui.button type="submit" size="lg">{{ __($copy.'.action') }}</x-ui.button>
            </div>
            @if ($passwordPilot)
                <div data-account-password-pilot="actions" hidden></div>
            @endif
        </form>
    </x-composite.card>
</x-pages::account.components.layout>
