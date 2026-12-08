@php
    $live = filled($action ?? null);
    $reactFields = $live && ! request()->routeIs('dev.*') && config('app.auth_fields_pilot') === true
        && array_intersect($fields ?? [], ['login', 'name', 'username', 'email']) !== [];
    $copy = 'auth-screens.screens.'.$screen;
    $fieldNames = array_map(static fn ($field) => $field === 'new_password' ? 'password' : $field, $fields ?? []);
    $formErrors = $live ? array_diff_key($errors->getMessages(), array_flip($fieldNames)) : [];
    $canConfirmWithPasskey = $live && ($passkeyConfirmation ?? false);
    $reactSubmit = $reactFields && ! $canConfirmWithPasskey
        && in_array($screen, ['login', 'register', 'forgot-password', 'reset-password'], true);
    $challengeNavigation = isset($cancelAction, $navigation) && in_array($screen, ['two-factor', 'recovery-code'], true);
@endphp
<x-layouts::auth :title="__($copy.'.title')" :description="__($copy.'.description')" :context="$context ?? 'workspace'" :theme="$theme ?? 'system'" :back-link="$backLink ?? null" :passkey-client="$canConfirmWithPasskey || ($live && $screen === 'two-factor')" :react-intro="! request()->routeIs('dev.*') && config('app.auth_presentation_pilot') === true" :react-fields="$reactFields">
    @if (isset($catalogUrl, $themeUrl))
        <x-slot:headerActions>
            <nav class="auth-preview-controls" aria-label="{{ __('auth-screens.catalog') }}">
                <x-ui.button :href="$catalogUrl" variant="ghost" size="sm" leading-icon="grid">{{ __('auth-screens.catalog_back') }}</x-ui.button>
                <x-ui.button :href="$themeUrl" variant="outline" size="icon" :icon="$theme === 'dark' ? 'sun' : 'moon'" :label="__('auth-screens.appearance')" />
            </nav>
        </x-slot:headerActions>
    @endif

    @isset($status)
        <x-ui.alert>{{ $status }}</x-ui.alert>
    @endisset

    @if ($formErrors !== [])
        <x-ui.alert variant="danger">
            <p>{{ __('auth-screens.messages.form_error') }}</p>
            <ul>
                @foreach (array_merge(...array_values($formErrors)) as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @isset($feedback)
        <x-ui.alert>{{ $feedback }}</x-ui.alert>
    @endisset
    @isset($message)
        <x-ui.alert>{{ __('auth-screens.messages.'.$message) }}</x-ui.alert>
    @endisset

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

        @foreach ($fields ?? [] as $field)
            <x-pages::auth.components.field :field="$field" :live="$live" :react-field="$reactFields" :link="$fieldLinks[$field] ?? null" :initial-value="$fieldValues[$field] ?? null" />
        @endforeach
        @if ($remember ?? false)
            <label class="auth-remember"><x-ui.checkbox :name="$live ? 'remember' : null" value="1" /> {{ __('auth-screens.remember') }}</label>
        @endif
        @if ($live)
            <x-ui.button type="submit" size="lg" :data-auth-submit-fallback="$reactSubmit ? '' : null"
                :data-password-fallback="$canConfirmWithPasskey ? '' : null">{{ __($copy.'.action') }}</x-ui.button>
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

        @if ($live)
            </form>
        @else
            </div>
        @endif
    @endif

    @if ($live && $screen === 'login' && Route::has('login.passkey'))
        <x-ui.button :href="route('login.passkey')" variant="outline" leading-icon="shield">
            {{ __('auth-screens.passkey.title') }}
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
        <nav @class(['auth-challenge-navigation', 'auth-challenge-navigation--recovery' => $screen === 'recovery-code'])
            aria-label="{{ __('auth-screens.links.verification_navigation') }}">
            <x-ui.button :href="$navigation['url']" variant="outline" :size="$screen === 'recovery-code' ? 'lg' : 'md'" leading-icon="key">{{ $navigation['label'] }}</x-ui.button>
            <form method="post" action="{{ $cancelAction }}">
                @csrf
                <x-ui.button variant="ghost" type="submit">{{ __('auth-screens.links.back_to_login') }}</x-ui.button>
            </form>
        </nav>
    @elseif (isset($cancelAction))
        <form class="auth-footer" method="post" action="{{ $cancelAction }}">
            @csrf
            <x-ui.button variant="link" type="submit">{{ __('auth-screens.links.back_to_login') }}</x-ui.button>
        </form>
    @endif

    @isset($logoutAction)
        <form class="auth-footer" method="post" action="{{ $logoutAction }}">
            @csrf
            <x-ui.button variant="link" type="submit">{{ __('auth-screens.links.logout') }}</x-ui.button>
        </form>
    @endisset

    @if (! $challengeNavigation && ! empty($navigation))
        <div class="auth-footer">
            @isset($prompt)
                <span>{{ __('auth-screens.prompts.'.$prompt) }}</span>
            @endisset
            <a class="auth-link" href="{{ $navigation['url'] }}">{{ $navigation['label'] }}</a>
        </div>
    @endif
</x-layouts::auth>
