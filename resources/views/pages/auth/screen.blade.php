@php
    $live = filled($action ?? null);
    $copy = 'auth-screens.screens.'.$screen;
    $previewAction = ! $live && ! isset($previewNext);
@endphp
<x-layouts::auth :title="__($copy.'.title')" :description="__($copy.'.description')" :context="$context ?? 'workspace'" :theme="$theme ?? 'system'" :back-link="$backLink ?? null">
    @if (isset($catalogUrl, $themeUrl))
        <x-slot:headerActions>
            <nav class="auth-preview-controls" aria-label="{{ __('auth-screens.catalog') }}">
                <x-ui.button :href="$catalogUrl" variant="ghost" size="sm" leading-icon="grid">{{ __('auth-screens.catalog_back') }}</x-ui.button>
                <x-ui.button :href="$themeUrl" variant="outline" size="icon" :icon="$theme === 'dark' ? 'sun' : 'moon'" :label="__('auth-screens.appearance')" />
            </nav>
        </x-slot:headerActions>
    @endif

    @isset($feedback)
        <x-ui.alert>{{ $feedback }}</x-ui.alert>
    @endisset
    @isset($message)
        @if ($screen === 'passkey')
            <p class="auth-device-note">
                <x-pages::auth.components.provider-icon provider="passkey" />
                <span>{{ __('auth-screens.messages.'.$message) }}</span>
            </p>
        @else
            <x-ui.alert>{{ __('auth-screens.messages.'.$message) }}</x-ui.alert>
        @endif
    @endisset

    @if ($showAction ?? true)
        @if ($live)
            <form class="auth-form" method="post" action="{{ $action }}">
                @csrf
                @if (isset($resetToken))
                    <input type="hidden" name="token" value="{{ $resetToken }}">
                @endif
                @if (isset($resetEmail))
                    <input type="hidden" name="email" value="{{ $resetEmail }}">
                @endif
        @else
            <div class="auth-form" @if ($previewAction) data-auth-preview-action @endif>
        @endif

        @foreach ($fields ?? [] as $field)
            <x-pages::auth.components.field :field="$field" :live="$live" :link="$fieldLinks[$field] ?? null" />
        @endforeach
        @if ($remember ?? false)
            <label class="auth-remember"><x-ui.checkbox :name="$live ? 'remember' : null" value="1" /> {{ __('auth-screens.remember') }}</label>
        @endif
        @if ($live)
            <x-ui.button type="submit" size="lg">{{ __($copy.'.action') }}</x-ui.button>
        @elseif (isset($previewNext))
            <x-ui.button :href="$previewNext" size="lg">{{ __($copy.'.action') }}</x-ui.button>
        @elseif ($previewAction)
            <x-ui.button size="lg" disabled data-auth-preview-button>{{ __($copy.'.action') }}</x-ui.button>
            <p class="auth-preview-status" id="auth-preview-status" role="status"
                data-incomplete="{{ __('auth-screens.feedback.otp_incomplete') }}"
                data-preview="{{ __('auth-screens.feedback.preview_only') }}"></p>
            <noscript><p>{{ __('auth-screens.feedback.preview_javascript') }}</p></noscript>
        @endif

        @if ($live)
            </form>
        @else
            </div>
        @endif
    @endif

    @if (! empty($providers) || isset($passkeyUrl))
        <div class="auth-methods">
            <div class="auth-divider">{{ __('auth-screens.or') }}</div>
            @isset($passkeyUrl)
                <x-ui.button :href="$passkeyUrl" variant="outline" size="lg">
                    <x-pages::auth.components.provider-icon provider="passkey" />
                    {{ __('auth-screens.screens.passkey.title') }}
                </x-ui.button>
            @endisset
            @if (! empty($providers))
                <div class="auth-providers">
                    @foreach ($providers as $provider => $url)
                        <x-ui.button :href="$url" variant="outline" :label="__('auth-screens.providers.'.$provider)">
                            <x-pages::auth.components.provider-icon :provider="$provider" />
                            {{ $provider === 'google' ? 'Google' : 'Apple' }}
                        </x-ui.button>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if (! empty($navigation))
        <div class="auth-footer">
            @isset($prompt)
                <span>{{ __('auth-screens.prompts.'.$prompt) }}</span>
            @endisset
            <a class="auth-link" href="{{ $navigation['url'] }}">{{ $navigation['label'] }}</a>
        </div>
    @endif
</x-layouts::auth>
