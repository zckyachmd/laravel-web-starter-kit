@props([
    'title',
    'brand',
    'brandLabel' => null,
    'brandDescription' => null,
    'homeUrl',
    'helpUrl',
    'navigation',
    'commands',
    'account' => null,
    'preview' => false,
    'appearance' => false,
])

<!doctype html>
<html lang="{{ app()->getLocale() }}" data-theme="system" data-palette="sand" data-accent="zinc"
    @if ($appearance) data-appearance-options="system light dark" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    @if ($preview)
        <meta name="robots" content="noindex, nofollow">
    @endif
    @if ($appearance)
        <x-shell.preview-preferences />
    @endif
    <title>{{ $title }} · {{ $brand }}</title>
    @vite(['resources/css/app.css', 'resources/css/app-shell.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell" data-app-shell @if ($preview) data-app-shell-preview @endif>
        <a class="app-shell-skip" href="#workspace-content">{{ __('workspace.skip_to_content') }}</a>
        <aside class="app-shell-sidebar" id="workspace-sidebar">
            <a class="app-shell-brand" href="{{ $homeUrl }}" aria-label="{{ $brand }}">
                <span class="app-shell-brand__mark"><x-ui.icon name="layers" size="lg" /></span>
                <span class="app-shell-brand__name">
                    <strong>{{ $brandLabel ?? $brand }}</strong>
                    @if ($brandDescription)
                        <small>{{ $brandDescription }}</small>
                    @endif
                </span>
            </a>
            <div class="app-shell-sidebar__body">
                @isset($context)
                    {{ $context }}
                @endisset
                <x-shell.navigation :groups="$navigation" />
            </div>
            <div class="app-shell-sidebar__footer">
                @if ($account)
                    @include('pages.workspace.profile')
                @endif
            </div>
        </aside>
        <div class="app-shell-panel">
            <header class="app-shell-topbar">
                <div class="app-shell-topbar__start">
                    <x-ui.button icon="panel-left" variant="ghost" :label="__('workspace.toggle_sidebar')" aria-controls="workspace-sidebar" aria-expanded="true" data-shell-collapse hidden />
                    <x-ui.button icon="menu" variant="ghost" :label="__('workspace.open_navigation')" aria-haspopup="dialog" aria-controls="workspace-navigation" data-shell-open="workspace-navigation" hidden />
                    <a class="app-shell-mobile-brand" href="{{ $homeUrl }}" aria-label="{{ $brand }}">
                        <span class="app-shell-brand__mark"><x-ui.icon name="layers" /></span>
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
                    <x-ui.button leading-icon="search" variant="secondary" class="app-shell-search-trigger" :label="__('workspace.search')" aria-haspopup="dialog" aria-controls="workspace-command" data-shell-open="workspace-command" hidden>
                        <span>{{ __('workspace.search') }}</span>
                        <kbd aria-hidden="true">⌘ K</kbd>
                    </x-ui.button>
                    <x-ui.button class="app-shell-topbar-help" :href="$helpUrl" icon="info" variant="ghost" :label="__('workspace.help')" />
                    @isset($utilities)
                        <div class="app-shell-topbar__utilities" data-shell-utilities-home>
                            <div class="app-shell-utilities" data-shell-utilities>{{ $utilities }}</div>
                        </div>
                    @endisset
                    @if ($account)
                        <details class="app-shell-utility app-shell-account-menu">
                            <summary aria-label="{{ $account['name'] }}">
                                <span class="app-shell-topbar__account" aria-hidden="true">{{ $account['initials'] }}</span>
                                <x-ui.icon name="chevron-down" size="sm" />
                            </summary>
                            <div class="app-shell-utility__surface">
                                <strong>{{ $account['name'] }}</strong>
                                <small>{{ $account['description'] ?? '' }}</small>
                            </div>
                        </details>
                    @endif
                </div>
            </header>
            <main class="app-shell-content" id="workspace-content" tabindex="-1">
                {{ $slot }}
            </main>
            <footer class="app-shell-footer">
                <p>© {{ now()->year }} {{ $brand }}</p>
                <div class="app-shell-footer__links">
                    <a class="ds-text-link" href="{{ $helpUrl }}">{{ __('workspace.help') }}</a>
                    <span><span class="sr-only">{{ __('workspace.version', ['version' => config('app.version')]) }}</span><span aria-hidden="true">{{ preg_match('/^\d/', config('app.version')) ? 'v'.config('app.version') : config('app.version') }}</span></span>
                </div>
            </footer>
        </div>

        <dialog id="workspace-navigation" class="app-shell-dialog app-shell-drawer" aria-labelledby="workspace-navigation-title">
            <div class="app-shell-drawer__heading">
                <span class="app-shell-brand__mark"><x-ui.icon name="layers" size="lg" /></span>
                <span class="app-shell-brand__name">
                    <strong>{{ $brandLabel ?? $brand }}</strong>
                    @if ($brandDescription)
                        <small>{{ $brandDescription }}</small>
                    @endif
                </span>
                <span class="sr-only" id="workspace-navigation-title">{{ __('workspace.navigation') }}</span>
                <form method="dialog"><x-ui.button type="submit" icon="x" variant="ghost" :label="__('workspace.close')" autofocus /></form>
            </div>
            <div class="app-shell-drawer__body">
                @isset($mobileContext)
                    {{ $mobileContext }}
                @endisset
                <x-shell.navigation :groups="$navigation" />
            </div>
            @isset($utilities)
                <div class="app-shell-drawer__utilities" data-shell-utilities-mobile></div>
            @endisset
            @if ($account)
                <div class="app-shell-drawer__account">
                    @include('pages.workspace.profile')
                </div>
            @endif
        </dialog>

        <dialog id="workspace-command" class="app-shell-dialog app-shell-command" aria-labelledby="workspace-command-title">
            <div class="app-shell-dialog__heading">
                <x-ui.heading id="workspace-command-title" size="subsection">{{ __('workspace.search') }}</x-ui.heading>
                <form method="dialog"><x-ui.button type="submit" icon="x" variant="ghost" :label="__('workspace.close')" /></form>
            </div>
            <div class="app-shell-command__body">
                <x-ui.label for="workspace-command-search">{{ __('workspace.search_label') }}</x-ui.label>
                <div class="ds-search-control">
                    <x-ui.icon name="search" size="sm" />
                    <x-ui.input id="workspace-command-search" type="search" maxlength="100" autocomplete="off" aria-controls="workspace-command-results" data-shell-search autofocus />
                </div>
                <ul id="workspace-command-results" class="app-shell-command__results" aria-label="{{ __('workspace.search_results') }}">
                    @foreach ($commands as $command)
                        <li>
                            <a href="{{ $command['url'] }}" class="app-shell-command__result">
                                <x-ui.icon :name="$command['icon']" />
                                {{ $command['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p data-shell-empty role="status" hidden>{{ __('workspace.no_results') }}</p>
            </div>
        </dialog>
    </div>
</body>
</html>
