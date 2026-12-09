@php
    $copy = 'auth-screens.screens.confirm-password';
    $error = $errors->first('password');
    $otherErrors = array_diff_key($errors->getMessages(), ['password' => true]);
    $reactIntro = config('app.auth_presentation_pilot') === true;
@endphp
<x-layouts::auth :title="__($copy.'.title')" :description="__($copy.'.description')" context="security"
    :back-link="$backLink" :passkey-client="$passkeyConfirmation" :react-intro="$reactIntro" :react-fields="true">
    @if ($otherErrors !== [])
        <x-ui.alert variant="danger">
            <p>{{ __('auth-screens.messages.form_error') }}</p>
            <ul>
                @foreach (array_merge(...array_values($otherErrors)) as $otherError)
                    <li>{{ $otherError }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($passkeyConfirmation)
        <div class="space-y-4" data-passkey-confirmation hidden>
            <x-pages::auth.components.passkey-form mode="confirm" confirmation-alert />
            <div class="auth-divider">{{ __('auth-screens.passkey.or_password') }}</div>
        </div>
    @endif

    <form class="auth-form" method="post" action="{{ $action }}">
        @csrf
        <div class="contents" data-auth-confirm-password-fallback>
            <div class="auth-field">
                <x-ui.label for="auth-password">{{ __('auth-screens.fields.password') }}</x-ui.label>
                <x-ui.input id="auth-password" name="password" type="password" autocomplete="current-password" :error="$error" reveal required />
                @if ($error)
                    <small id="auth-password-error" class="ui-field-error" role="alert">{{ $error }}</small>
                @endif
            </div>
            <x-ui.button type="submit" size="lg" class="w-full" :data-password-fallback="$passkeyConfirmation ? '' : null">{{ __($copy.'.action') }}</x-ui.button>
        </div>
        <div class="contents" data-auth-confirm-password-react hidden></div>
    </form>
</x-layouts::auth>
