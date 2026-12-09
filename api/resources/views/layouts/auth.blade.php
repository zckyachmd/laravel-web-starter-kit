@props(['title', 'description' => null, 'context' => 'workspace', 'theme' => 'system', 'backLink' => null, 'passkeyClient' => false, 'reactIntro' => false, 'reactFields' => false])

@php($preferences = \App\Http\Middleware\ResolveWebPreferences::canSwitchOn(request()))

<x-layouts::public
    :title="$title"
    :description="$description"
    :show-sign-in="false"
    :theme="$theme"
    :appearance="$preferences"
    :page-styles="['resources/css/layouts/auth.css']"
    :page-scripts="['resources/js/app.js', ...($preferences ? ['resources/js/layouts/auth.js'] : []), ...($passkeyClient ? ['resources/js/pages/auth/factors.js'] : []), ...(($reactIntro || $reactFields) ? ['resources/js/react-users-pilot.js'] : [])]"
>
    @if ($preferences)
        <x-slot:headerActions><x-layouts::auth.components.preferences /></x-slot:headerActions>
    @elseif (isset($headerActions))
        <x-slot:headerActions>{{ $headerActions }}</x-slot:headerActions>
    @endif

    <section @class(['auth-card', 'auth-card--security' => $context === 'security']) aria-labelledby="auth-title">
        @if ($context !== 'security')
            <aside class="auth-brand">
                <svg class="auth-brand__motif" aria-hidden="true" viewBox="0 0 500 360" fill="none" stroke="currentColor" stroke-width="1.2">
                    <path d="M15 146 250 36 485 146 250 256Z M15 176 250 66 485 176 250 286Z M15 206 250 96 485 206 250 316Z M15 236 250 126 485 236 250 346Z"/>
                </svg>
                <div>
                    <p class="auth-brand__kicker">{{ __('auth-screens.'.$context.'.label') }}</p>
                    <p class="auth-brand__title">{{ __('auth-screens.'.$context.'.title') }}</p>
                </div>
                <p class="auth-brand__note">{{ __('auth-screens.'.$context.'.note') }}</p>
            </aside>
        @endif
        <div class="auth-card__body">
            <div class="auth-card__heading">
                @if (isset($backNavigation))
                    {{ $backNavigation }}
                @elseif ($backLink)
                    <x-ui.button :href="$backLink['url']" variant="back">{{ $backLink['label'] }}</x-ui.button>
                @endif
                <header class="auth-intro">
                    @if ($context === 'security')
                        <div class="auth-security-label">
                            <span class="auth-security-label__icon"><x-ui.icon name="shield" /></span>
                            <span>{{ __('auth-screens.security.label') }}</span>
                        </div>
                    @endif
                    <h1 id="auth-title" @if ($reactIntro) data-auth-intro @endif>{{ $title }}</h1>
                    @if ($description)
                        <p @if ($reactIntro) data-auth-intro @endif>{{ $description }}</p>
                    @endif
                </header>
            </div>
            {{ $slot }}
        </div>
    </section>
</x-layouts::public>
