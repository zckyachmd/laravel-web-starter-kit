@php
    $copy = 'auth-screens.screens.confirm-password';
    $error = $errors->first('password');
    $otherErrors = array_diff_key($errors->getMessages(), ['password' => true]);
    $reactIntro = config('app.auth_presentation_pilot') === true;
    $page = [
        'label' => __('auth-screens.fields.password'),
        'submit' => __($copy.'.action'),
        'error' => $error !== '' ? $error : null,
        'language' => app()->getLocale() === 'id' ? 'id' : 'en',
        'passkeyEnabled' => $passkeyConfirmation,
        'action' => $action,
        'csrf' => csrf_token(),
        'errors' => array_merge(...array_values($otherErrors)),
        'errorHeading' => __('auth-screens.messages.form_error'),
    ];
@endphp
<x-layouts::auth :title="__($copy.'.title')" :description="__($copy.'.description')" context="security"
    :back-link="$backLink" :passkey-client="$passkeyConfirmation" :react-intro="$reactIntro">
    @vite('resources/js/pages/auth/confirm-password.js')
    @if ($otherErrors !== [])
        <div class="contents" data-auth-confirm-feedback-fallback>
            <x-ui.alert variant="danger">
                <p>{{ __('auth-screens.messages.form_error') }}</p>
                <ul>
                    @foreach (array_merge(...array_values($otherErrors)) as $otherError)
                        <li>{{ $otherError }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        </div>
        <div class="contents" data-auth-confirm-feedback-react hidden></div>
    @endif

    @if ($passkeyConfirmation)
        <div class="space-y-4" data-passkey-confirmation hidden>
            <x-pages::auth.components.passkey-form mode="confirm" confirmation-alert />
            <div class="auth-divider">{{ __('auth-screens.passkey.or_password') }}</div>
        </div>
    @endif

    <div class="contents" data-auth-confirm-password-host>
        <div class="contents" data-auth-confirm-password-fallback>
            <form class="auth-form" method="post" action="{{ $action }}">
                @csrf
                <div class="auth-field">
                    <x-ui.label for="auth-password">{{ $page['label'] }}</x-ui.label>
                    <x-ui.input id="auth-password" name="password" type="password" autocomplete="current-password" :error="$error" reveal required />
                    @if ($error)
                        <small id="auth-password-error" class="ui-field-error" role="alert">{{ $error }}</small>
                    @endif
                </div>
                <x-ui.button type="submit" size="lg" class="w-full" :data-password-fallback="$passkeyConfirmation ? '' : null">{{ $page['submit'] }}</x-ui.button>
            </form>
        </div>
        <div class="contents" data-auth-confirm-password-react hidden></div>
        <script type="application/json" id="confirm-password-page-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>
    </div>
</x-layouts::auth>
