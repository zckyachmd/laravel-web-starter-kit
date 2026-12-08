@props(['tab' => 'profile', 'showNavigation' => true, 'contentTitle' => null, 'pageAssets' => []])

<x-pages::workspace.components.admin-shell :logout-url="route('logout')" :title="$contentTitle ?? __('account.preferences.account_title')"
    :page-assets="$showNavigation ? ['resources/css/pages/account/layout.css', ...$pageAssets] : $pageAssets">
    @if ($showNavigation)
        <div class="mx-auto grid w-full max-w-[61.75rem] gap-group" data-account-layout>
            <header class="grid justify-items-start gap-field text-start">
                <x-ui.heading level="1" size="display">{{ __('account.preferences.account_title') }}</x-ui.heading>
                <x-ui.text tone="muted">{{ __('account.preferences.description') }}</x-ui.text>
            </header>

            <nav aria-label="{{ __('account.preferences.account_title') }}" class="account-section-nav" data-account-tabs>
                @foreach ([
                    ['profile', request()->routeIs('account.profile.pilot') ? 'account.profile.pilot' : 'account.profile.show', 'account.profile.title', 'user'],
                    ['preferences', request()->routeIs('account.preferences.pilot') ? 'account.preferences.pilot' : 'account.preferences.edit', 'account.preferences.title', 'sliders'],
                    ['security', 'account.security', 'account.preferences.security', 'shield'],
                ] as [$key, $routeName, $label, $icon])
                    @if (Route::has($routeName))
                        <a href="{{ route($routeName) }}" @if ($tab === $key) aria-current="page" @endif>
                            <x-ui.icon :name="$icon" size="sm" />
                            {{ __($label) }}
                        </a>
                    @endif
                @endforeach
            </nav>

            {{ $slot }}
        </div>
    @else
        {{ $slot }}
    @endif
</x-pages::workspace.components.admin-shell>
