@props(['title', 'localeQuery' => [], 'preview' => false])

@php
    $brand = config('app.name');
    $brandLabel = $brand;
    if ($preview && ($brand === 'Laravel' || $brand === 'Workspace')) {
        $brand = 'Laravel Web Starter Kit';
        $brandLabel = 'Starter Kit';
    }

    $homeUrl = route($preview ? 'dev.workspace' : 'dashboard');
    $helpUrl = route($preview ? 'dev.workspace.help' : 'dashboard.help');
    $workspaceLinks = [
        ['url' => $homeUrl, 'label' => __('workspace.dashboard'), 'icon' => 'monitor', 'current' => request()->routeIs('dashboard', 'dev.workspace')],
    ];
    $resourceLinks = [];
    if ($preview) {
        $workspaceLinks[] = ['url' => route('dev.workspace.listings'), 'label' => __('workspace.listing_page'), 'icon' => 'folder', 'current' => request()->routeIs('dev.workspace.listings')];
        $resourceLinks[] = ['url' => route('dev.design-system'), 'label' => __('workspace.workbench'), 'icon' => 'plus'];
    }
    $resourceLinks[] = ['url' => $helpUrl, 'label' => __('workspace.help'), 'icon' => 'info', 'current' => request()->routeIs('dashboard.help', 'dev.workspace.help')];
    $navigation = [
        ['label' => __('workspace.title'), 'links' => $workspaceLinks],
        ['label' => __('workspace.resources'), 'links' => $resourceLinks],
    ];
    $accountName = $preview ? 'Alya Maulana' : (auth()->user()?->name ?: __('workspace.account'));
    $account = [
        'name' => $accountName,
        'initials' => \Illuminate\Support\Str::of($accountName)->squish()->explode(' ')->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''),
        'description' => __($preview ? 'workspace.fixture_account' : 'workspace.signed_in'),
    ];
    $commands = array_merge(...array_column($navigation, 'links'));
    $localeUrl = fn (string $locale) => request()->url().'?'.http_build_query(array_replace($localeQuery, ['lang' => $locale]));
@endphp

<x-shell.layout
    :$title :$brand :$navigation :$commands :$account :$preview
    :home-url="$homeUrl" :help-url="$helpUrl" :$brandLabel
    :brand-description="$preview ? __('workspace.admin_console') : null"
    appearance
>
    <x-slot:utilities>
        <details class="app-shell-utility">
            <summary title="{{ __('design-system.appearance') }}">
                <x-ui.icon name="sun" />
                <span class="sr-only">{{ __('design-system.appearance') }}</span>
            </summary>
            <div class="app-shell-utility__surface">
                <x-ui.label for="workspace-appearance">{{ __('design-system.appearance') }}</x-ui.label>
                <x-ui.select id="workspace-appearance" data-preview-appearance-control>
                    @foreach (['system', 'light', 'dark'] as $option)
                        <option value="{{ $option }}">{{ __('design-system.'.$option) }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.button size="sm" variant="ghost" data-preview-appearance-reset>{{ __('workspace.reset_appearance') }}</x-ui.button>
            </div>
        </details>
        @if ($preview)
            <details class="app-shell-utility">
                <summary title="{{ __('design-system.catalog.language') }}">
                    <x-ui.icon name="globe" />
                    <span class="sr-only">{{ __('design-system.catalog.language') }}</span>
                </summary>
                <div class="app-shell-utility__surface">
                    <a class="app-shell-command__result" lang="en" hreflang="en" href="{{ $localeUrl('en') }}" @if (app()->isLocale('en')) aria-current="true" @endif>English</a>
                    <a class="app-shell-command__result" lang="id" hreflang="id" href="{{ $localeUrl('id') }}" @if (app()->isLocale('id')) aria-current="true" @endif>Indonesia</a>
                </div>
            </details>
        @endif
    </x-slot:utilities>

    {{ $slot }}
</x-shell.layout>
