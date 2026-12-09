@php
    $live = filled($action ?? null);
    $reactPasswordRecovery = config('app.react_workspace') === true
        && request()->routeIs('password.request', 'password.reset')
        && in_array($screen, ['forgot-password', 'forgot-sent', 'reset-password', 'reset-invalid'], true);
    $reactEntry = $live && config('app.react_workspace') === true && request()->routeIs('login', 'register')
        && in_array($screen, ['login', 'register'], true);
    $reactVerifyEmail = $live && $screen === 'verify-email' && request()->routeIs('verification.notice')
        && config('app.react_workspace') === true;
    $verificationNotice = $reactVerifyEmail ? trim(($status ?? '').' '.__('auth-screens.messages.'.$message)) : null;
    $reactFields = ! $reactEntry && ! $reactPasswordRecovery && $live && ! request()->routeIs('dev.*') && config('app.auth_fields_pilot') === true
        && array_intersect($fields ?? [], ['login', 'name', 'username', 'email']) !== [];
    $copy = 'auth-screens.screens.'.$screen;
    $fieldNames = array_map(static fn ($field) => $field === 'new_password' ? 'password' : $field, $fields ?? []);
    $formErrors = $live && ! isset($loginPage) ? array_diff_key($errors->getMessages(), array_flip($fieldNames)) : [];
    $displayErrors = $loginPage['errors'] ?? array_merge(...array_values($formErrors));
    $displayNavigation = $loginPage['navigation'] ?? ($navigation ?? null);
    $canConfirmWithPasskey = $live && ($passkeyConfirmation ?? false);
    $reactSubmit = $reactFields && ! $canConfirmWithPasskey
        && in_array($screen, ['login', 'register', 'forgot-password', 'reset-password'], true);
    $reactChallenge = $live && config('app.react_workspace') === true && request()->routeIs('two-factor.login')
        && in_array($screen, ['two-factor', 'recovery-code'], true);
    $challengeNavigation = isset($cancelAction, $navigation) && in_array($screen, ['two-factor', 'recovery-code'], true);
@endphp
<x-layouts::auth :title="__($copy.'.title')" :description="__($copy.'.description')" :context="$context ?? 'workspace'" :theme="$theme ?? 'system'" :back-link="$backLink ?? null" :passkey-client="$canConfirmWithPasskey || ($live && $screen === 'two-factor')" :react-intro="! request()->routeIs('dev.*') && config('app.auth_presentation_pilot') === true" :react-fields="$reactFields">
    @if ($challengeNavigation)
        <x-slot:backNavigation>
            <form method="post" action="{{ $cancelAction }}" data-auth-challenge-back>
                @csrf
                <x-ui.button variant="back" type="submit">{{ __('auth-screens.links.back_to_login') }}</x-ui.button>
            </form>
        </x-slot:backNavigation>
    @endif

    @if (isset($catalogUrl, $themeUrl))
        <x-slot:headerActions>
            <nav class="auth-preview-controls" aria-label="{{ __('auth-screens.catalog') }}">
                <x-ui.button :href="$catalogUrl" variant="ghost" size="sm" leading-icon="grid">{{ __('auth-screens.catalog_back') }}</x-ui.button>
                <x-ui.button :href="$themeUrl" variant="outline" size="icon" :icon="$theme === 'dark' ? 'sun' : 'moon'" :label="__('auth-screens.appearance')" />
            </nav>
        </x-slot:headerActions>
    @endif

    @if ($reactEntry)
        <div class="contents" data-auth-entry-fallback>
    @elseif ($reactVerifyEmail)
        <div class="contents" data-auth-verify-email-fallback>
    @endif
    @if (isset($loginSsrBody))
        {{ $loginSsrBody }}
    @else
    @if ($reactChallenge)
        <div class="contents" data-auth-challenge-fallback>
    @endif

    @if ($reactPasswordRecovery)
        <div class="contents" data-password-recovery-feedback-fallback>
    @endif
    @if (isset($status) && ! $reactVerifyEmail)
        @if ($screen === 'verify-email' && isset($message))
            <x-ui.alert>{{ $status }} {{ __('auth-screens.messages.'.$message) }}</x-ui.alert>
        @else
            <x-ui.alert>{{ $status }}</x-ui.alert>
        @endif
    @endif

    @if ($displayErrors !== [])
        <x-ui.alert variant="danger">
            <p>{{ $loginPage['errorHeading'] ?? __('auth-screens.messages.form_error') }}</p>
            <ul>
                @foreach ($displayErrors as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @isset($feedback)
        <x-ui.alert>{{ $feedback }}</x-ui.alert>
    @endisset
    @if ($reactVerifyEmail)
        <x-ui.alert>{{ $verificationNotice }}</x-ui.alert>
    @elseif (isset($message) && ($screen !== 'verify-email' || ! isset($status)))
        <x-ui.alert>{{ __('auth-screens.messages.'.$message) }}</x-ui.alert>
    @endif

    @if ($reactPasswordRecovery)
        </div>
        <div class="contents" data-password-recovery-body hidden></div>
    @endif

    @if ($canConfirmWithPasskey)
        <div class="space-y-4" data-passkey-confirmation hidden>
            <x-pages::auth.components.passkey-form mode="confirm" />
            <div class="auth-divider">{{ __('auth-screens.passkey.or_password') }}</div>
        </div>
    @endif

    @if ($showAction ?? true)
        @if ($live)
            <form class="auth-form" method="post" action="{{ $action }}">
                @csrf
                @isset($method)
                    @method($method)
                @endisset
                @if (isset($resetToken))
                    <input type="hidden" name="token" value="{{ $resetToken }}">
                @endif
        @else
            <div class="auth-form">
        @endif

        @if ($reactPasswordRecovery)
            @if ($screen === 'reset-password')
                <x-pages::auth.components.field field="email" :live="$live" :initial-value="$fieldValues['email']" read-only />
            @endif
            <div class="contents" data-password-recovery-fallback>
        @endif
        @foreach ($fields ?? [] as $field)
            @continue($reactPasswordRecovery && $screen === 'reset-password' && $field === 'email')
            <x-pages::auth.components.field :field="$field" :live="$live" :login-field="$loginPage['fields'][$field] ?? null" :react-field="$reactFields" :link="$fieldLinks[$field] ?? null" :initial-value="$fieldValues[$field] ?? null" :read-only="in_array($field, $readOnlyFields ?? [], true)" />
        @endforeach
        @if ($remember ?? false)
            <label class="auth-remember"><x-ui.checkbox :name="$live ? 'remember' : null" value="1" /> {{ $loginPage['rememberLabel'] ?? __('auth-screens.remember') }}</label>
        @endif
        @if ($live)
            <x-ui.button type="submit" size="lg" :class="($reactPasswordRecovery || $reactEntry || $reactChallenge) ? 'w-full' : null" :data-auth-submit-fallback="$reactSubmit ? '' : null"
                :data-password-fallback="$canConfirmWithPasskey ? '' : null">{{ $loginPage['submitLabel'] ?? __($copy.'.action') }}</x-ui.button>
            @if ($reactSubmit)
                <div data-auth-submit hidden></div>
            @endif
        @elseif (isset($previewNext))
            @if ($previewUnavailable ?? false)
                <x-ui.button :href="$previewNext" size="lg" data-auth-preview-action>{{ __($copy.'.action') }}</x-ui.button>
                <p role="status" class="text-sm text-muted-foreground" data-auth-preview-feedback data-message="{{ __('auth-screens.feedback.unavailable') }}"></p>
            @else
                <x-ui.button :href="$previewNext" size="lg">{{ __($copy.'.action') }}</x-ui.button>
            @endif
        @endif

        @if ($reactPasswordRecovery)
            </div>
            <div class="contents" data-password-recovery-controls="{{ $screen }}" hidden></div>
        @endif

        @if ($live)
            </form>
        @else
            </div>
        @endif
    @endif

    @if ($reactPasswordRecovery)
        <div class="contents" data-password-recovery-navigation-fallback>
    @endif

    @isset($recoveryLink)
        <div class="contents">
            <x-ui.button :href="$recoveryLink" size="lg">{{ __($copy.'.action') }}</x-ui.button>
        </div>
    @endisset

    @if (isset($loginPage['passkey']))
        <x-ui.button :href="$loginPage['passkey']['url']" variant="outline" leading-icon="shield">
            {{ $loginPage['passkey']['label'] }}
        </x-ui.button>
    @endif

    @if (! $live && isset($previewPasskeyUrl))
        <x-ui.button :href="$previewPasskeyUrl" variant="outline" leading-icon="shield">
            {{ __('auth-screens.passkey.title') }}
        </x-ui.button>
    @endif

    @if (! empty($providers))
        <div class="auth-divider">{{ __('auth-screens.or') }}</div>
        <div class="auth-providers">
            @foreach ($providers as $provider => $url)
                <x-ui.button :href="$url" variant="outline" :label="__('auth-screens.providers.'.$provider)">
                    <x-pages::auth.components.provider-icon :provider="$provider" />
                    {{ $provider === 'google' ? 'Google' : 'Apple' }}
                </x-ui.button>
            @endforeach
        </div>
    @endif

    @if ($challengeNavigation)
        <nav class="auth-challenge-navigation"
            aria-label="{{ __('auth-screens.links.verification_navigation') }}"
            @if ($reactChallenge) data-auth-challenge-navigation @endif>
            <x-ui.button :href="$navigation['url']" variant="outline" size="lg" leading-icon="key">@if ($reactChallenge)<span>{{ $navigation['label'] }}</span>@else{{ $navigation['label'] }}@endif</x-ui.button>
        </nav>
    @endif

    @isset($logoutAction)
        <form class="auth-footer" method="post" action="{{ $logoutAction }}">
            @csrf
            <x-ui.button variant="link" type="submit">{{ __('auth-screens.links.logout') }}</x-ui.button>
        </form>
    @endisset

    @if (! $challengeNavigation && ! empty($displayNavigation))
        <div class="auth-footer">
            @isset($prompt)
                <span>{{ $displayNavigation['prompt'] ?? __('auth-screens.prompts.'.$prompt) }}</span>
            @endisset
            <a class="auth-link" href="{{ $displayNavigation['url'] }}">{{ $displayNavigation['label'] }}</a>
        </div>
    @endif
    @if ($reactPasswordRecovery)
        </div>
        <div class="contents" data-password-recovery-navigation hidden></div>
        @include('pages.auth.components.password-recovery-handoff')
    @endif

    @endif

    @if ($reactEntry)
        </div>
        @include('pages.auth.components.entry-handoff')
    @elseif ($reactVerifyEmail)
        </div>
        @include('pages.auth.components.verify-email-handoff')
    @endif
    @if ($reactChallenge)
        </div>
        @include('pages.auth.components.challenge-handoff')
    @endif
</x-layouts::auth>
