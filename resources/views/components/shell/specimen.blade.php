@props(['title', 'localeQuery' => []])

@php
    $brand = config('app.name');
    $navigation = [
        [
            'label' => __('workspace.title'),
            'links' => [
                ['url' => route('dev.workspace'), 'label' => __('workspace.dashboard'), 'icon' => 'monitor', 'current' => request()->routeIs('dev.workspace')],
                ['url' => route('dev.workspace.listings'), 'label' => __('workspace.listings'), 'icon' => 'sliders', 'current' => request()->routeIs('dev.workspace.listings')],
            ],
        ],
        [
            'label' => __('workspace.resources'),
            'links' => [
                ['url' => route('dev.design-system'), 'label' => __('workspace.workbench'), 'icon' => 'plus'],
                ['url' => route('dev.workspace.help'), 'label' => __('workspace.help'), 'icon' => 'info', 'current' => request()->routeIs('dev.workspace.help')],
            ],
        ],
    ];
    $commands = array_merge(...array_column($navigation, 'links'));
    $localeUrl = fn (string $locale) => request()->url().'?'.http_build_query(array_replace($localeQuery, ['lang' => $locale]));
@endphp

<x-shell.layout
    :$title :$brand :$navigation :$commands
    :home-url="route('dev.workspace')" :help-url="route('dev.workspace.help')"
    :account="['initials' => 'AM', 'name' => 'Alya Maulana']"
    preview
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
    </x-slot:utilities>

    {{ $slot }}
</x-shell.layout>
