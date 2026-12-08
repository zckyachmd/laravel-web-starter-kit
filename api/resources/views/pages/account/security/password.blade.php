@php($copy = 'auth-screens.screens.update-password')

<x-pages::account.components.layout tab="security" :page-assets="['resources/css/layouts/auth.css']">
    <x-composite.card class="grid gap-group">
        <header class="grid gap-field">
            <x-ui.heading level="2" size="section">{{ __($copy.'.title') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __($copy.'.description') }}</x-ui.text>
        </header>

        @if ($status)
            <x-composite.toast density="compact" variant="success" icon="circle-check" position="bottom-right" :duration="5000" :title="$status" />
        @endif
        @if ($errors->any())
            <x-ui.alert variant="danger">{{ __('auth-screens.messages.form_error') }}</x-ui.alert>
        @endif

        <form class="auth-form w-full max-w-xl" method="post" action="{{ $action }}">
            @csrf
            @method($method)
            @foreach ($fields as $field)
                <x-pages::auth.components.field :$field :live="true" />
            @endforeach
            <div class="flex flex-wrap gap-action">
                <x-ui.button :href="route('account.security')" variant="outline" size="lg">{{ __('account.profile.cancel') }}</x-ui.button>
                <x-ui.button type="submit" size="lg">{{ __($copy.'.action') }}</x-ui.button>
            </div>
        </form>
    </x-composite.card>
</x-pages::account.components.layout>
