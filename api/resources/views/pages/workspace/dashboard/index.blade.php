@php
    $preview ??= false;
    $dashboardPilot ??= false;
    $pageAssets = ['resources/css/pages/workspace/dashboard.css'];

    if ($dashboardPilot) {
        $pageAssets[] = 'resources/js/react-users-pilot.js';
    }
@endphp

<x-pages::workspace.components.admin-shell :logout-url="$logoutUrl ?? null" :title="__('workspace.dashboard')" :$preview :page-assets="$pageAssets">
    @if ($dashboardPilot)
        <div id="dashboard-pilot-fallback" class="contents">
    @endif
    <div class="app-shell-page-heading workspace-dashboard-heading">
        <div class="grid gap-field">
            <x-ui.heading level="1" size="display">{{ __('workspace.dashboard') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('workspace.dashboard_description') }}</x-ui.text>
        </div>
        @if ($preview)
            <div class="workspace-hero-actions">
                <details class="app-shell-utility workspace-period">
                    <summary class="ui-button ui-button--outline ui-button--md">
                        <x-ui.icon name="clock" size="sm" />
                        {{ __('workspace-preview.dashboard.seven_days') }}
                        <x-ui.icon name="chevron-down" size="sm" />
                    </summary>
                    <div class="app-shell-utility__surface">
                        <a class="ds-text-link" href="#workspace-activity">{{ __('workspace-preview.dashboard.activity') }}</a>
                    </div>
                </details>
                <x-ui.button :href="route('dev.workspace.listings')" leading-icon="folder">{{ __('workspace-preview.navigation.listing_page') }}</x-ui.button>
            </div>
        @endif
    </div>
    @if ($preview)
        @include('pages.workspace.dashboard.components.preview')
    @else
        <x-composite.state :title="__('workspace.no_data_heading')">
            <x-slot:icon><x-ui.icon name="monitor" /></x-slot:icon>
            <x-ui.text tone="muted">{{ __('workspace.no_data_description') }}</x-ui.text>
        </x-composite.state>
    @endif
    @if ($dashboardPilot)
        </div>
        <div id="dashboard-pilot" hidden
            data-heading="{{ __('workspace.dashboard') }}"
            data-description="{{ __('workspace.dashboard_description') }}"
            data-empty-heading="{{ __('workspace.no_data_heading') }}"
            data-empty-description="{{ __('workspace.no_data_description') }}"></div>
    @endif
</x-pages::workspace.components.admin-shell>
