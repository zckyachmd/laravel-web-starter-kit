@php
    $copy = 'auth-screens.screens.verify-email';
    $reactIntro = config('app.auth_presentation_pilot') === true;
@endphp
<x-layouts::auth :title="__($copy.'.title')" :description="__($copy.'.description')" context="security" :react-intro="$reactIntro">
    @unless ($reactIntro)
        @vite('resources/js/react-users-pilot.js')
    @endunless

    <div class="contents" data-auth-verify-email-fallback>
        @if ($errors->any())
            <x-ui.alert variant="danger">
                <p>{{ __('auth-screens.messages.form_error') }}</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @isset($status)
            <x-ui.alert data-auth-verify-email-note>{{ $status }} {{ __('auth-screens.messages.'.$message) }}</x-ui.alert>
        @else
            <x-ui.alert data-auth-verify-email-note>{{ __('auth-screens.messages.'.$message) }}</x-ui.alert>
        @endisset

        <form class="auth-form" method="post" action="{{ $action }}">
            @csrf
            <x-ui.button type="submit" size="lg">{{ __($copy.'.action') }}</x-ui.button>
        </form>

        <form class="auth-footer" method="post" action="{{ $logoutAction }}">
            @csrf
            <x-ui.button variant="link" type="submit">{{ __('auth-screens.links.logout') }}</x-ui.button>
        </form>
    </div>
    <div class="contents" data-auth-verify-email-react hidden></div>
</x-layouts::auth>
