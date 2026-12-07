@props([
    'title',
    'brand',
    'brandLabel' => null,
    'brandDescription' => null,
    'brandLogo' => null,
    'brandIcon' => null,
    'homeUrl',
    'helpUrl',
    'navigation',
    'commands',
    'account' => null,
    'contextSwitcher' => null,
    'notificationItems' => [],
    'pageAssets' => [],
    'preview' => false,
    'appearance' => false,
])

@php
    $hasContextSwitcher = count($contextSwitcher['options'] ?? []) > 1;
    $brandLogo = $brandLogo ?? config('app.brand_logo');
    $brandIcon = $brandIcon ?? config('app.brand_icon');
    $accountTheme = $preview ? null : request()->attributes->get('account.theme');
@endphp

<!doctype html>
<html lang="{{ app()->getLocale() }}" data-theme="{{ $accountTheme ?? 'system' }}" data-palette="sand" data-accent="zinc"
    @if ($accountTheme) data-density-options="comfortable compact" data-account-theme="{{ route('account.preferences.appearance.update') }}" @endif
    @if ($appearance || ! $preview) data-appearance-options="system light dark" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    @if ($accountTheme)
        <meta name="csrf-token" content="{{ csrf_token() }}">
    @endif
    @if ($preview)
        <meta name="robots" content="noindex, nofollow">
    @endif
    @if ($appearance || ! $preview)
        @include('partials.head.appearance')
    @endif
    <title>{{ $title }} · {{ $brand }}</title>
    @include('partials.head.fonts')
    @vite(['resources/css/app.css', 'resources/css/layouts/admin.css', 'resources/js/app.js', 'resources/js/layouts/admin.js', ...$pageAssets])
</head>
<body class="app-shell-page">
    @if ($accountTheme)
        <span class="sr-only" role="status" data-account-theme-status data-failure-text="{{ __('account.preferences.theme_quick_failed') }}"></span>
    @endif
    <div class="app-shell" data-app-shell @if ($preview) data-app-shell-preview @endif>
        <a class="app-shell-skip" href="#workspace-content">{{ __('ui.shell.skip_to_content') }}</a>
        <aside class="app-shell-sidebar" id="workspace-sidebar">
            <a class="app-shell-brand" href="{{ $homeUrl }}" aria-label="{{ $brand }}">
                <x-layouts::admin.components.brand-mark :logo="$brandLogo" :icon="$brandIcon" />
                <span class="app-shell-brand__name">
                    <strong>{{ $brandLabel ?? $brand }}</strong>
                    @if ($brandDescription)
                        <small>{{ $brandDescription }}</small>
                    @endif
                </span>
            </a>
            <div class="app-shell-sidebar__body">
                <x-layouts::admin.components.navigation :groups="$navigation" />
            </div>
            @if ($hasContextSwitcher)
                <div class="app-shell-sidebar__footer">
                    <x-layouts::admin.components.context-switcher :context="$contextSwitcher" />
                </div>
            @endif
        </aside>
        <div class="app-shell-panel">
            <header class="app-shell-topbar">
                <div class="app-shell-topbar__start">
                    <span class="app-shell-collapse-slot">
                        <x-ui.button icon="panel-left" variant="ghost" :label="__('ui.shell.toggle_sidebar')" aria-controls="workspace-sidebar" aria-expanded="true" data-shell-collapse hidden />
                    </span>
                    <x-ui.button icon="menu" variant="ghost" :label="__('ui.shell.open_navigation')" aria-haspopup="dialog" aria-controls="workspace-navigation" data-shell-open="workspace-navigation" hidden />
                    <a class="app-shell-mobile-brand" href="{{ $homeUrl }}" aria-label="{{ $brand }}">
                        <x-layouts::admin.components.brand-mark :logo="$brandLogo" :icon="$brandIcon" />
                        <span class="app-shell-brand__name" aria-hidden="true">
                            <strong>{{ $brandLabel ?? $brand }}</strong>
                            @if ($brandDescription)<small>{{ $brandDescription }}</small>@endif
                        </span>
                    </a>
                    <p class="app-shell-topbar__crumb" aria-hidden="true">{{ __('workspace.title') }}</p>
                    <x-ui.icon name="chevron-right" size="sm" class="app-shell-topbar__crumb" />
                    <p class="app-shell-topbar__title">{{ $title }}</p>
                </div>
                <div class="app-shell-topbar__actions">
                    <x-ui.button leading-icon="search" variant="secondary" class="app-shell-search-trigger" :label="__('ui.shell.search')" aria-haspopup="dialog" aria-controls="workspace-command" aria-keyshortcuts="Control+K Meta+K" data-shell-open="workspace-command" hidden>
                        <span>{{ __('ui.shell.search') }}</span>
                        <x-ui.kbd :keys="['mod', 'K']" aria-hidden="true" />
                    </x-ui.button>
                    @isset($utilities)
                        <div class="app-shell-topbar__utilities" data-shell-utilities-home>
                            <div class="app-shell-utilities" data-shell-utilities>{{ $utilities }}</div>
                        </div>
                    @endisset
                    <x-layouts::admin.components.notifications :items="$notificationItems" :preview-read-actions="$preview" />
                    @if ($account)
                        <x-layouts::admin.components.account-menu :$account />
                    @endif
                </div>
            </header>
            <main class="app-shell-content" id="workspace-content" tabindex="-1">
                {{ $slot }}
            </main>
            <footer class="app-shell-footer">
                <p>© {{ now()->year }} {{ $brand }}</p>
                <div class="app-shell-footer__links">
                    <a href="{{ $helpUrl }}">{{ __('ui.shell.help') }}</a>
                    <span class="app-shell-footer__version"><span class="sr-only">{{ __('ui.shell.version', ['version' => config('app.version')]) }}</span><span aria-hidden="true">{{ preg_match('/^\d/', config('app.version')) ? 'v'.config('app.version') : config('app.version') }}</span></span>
                </div>
            </footer>
        </div>

        <x-layouts::admin.components.mobile-navigation :$brandLogo :$brandIcon :brand-label="$brandLabel ?? $brand"
            :$brandDescription :$navigation :has-utilities="isset($utilities)" :context-switcher="$hasContextSwitcher ? $contextSwitcher : null" />

        @if ($account)
            <x-layouts::admin.components.account-dialogs :$account />
        @endif

        <x-layouts::admin.components.command-palette :$commands :$appearance />
    </div>
</body>
</html>
