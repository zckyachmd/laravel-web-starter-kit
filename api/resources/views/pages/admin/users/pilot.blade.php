<x-pages::workspace.components.admin-shell :logout-url="route('logout')" :title="__('admin-users.title')"
    :page-assets="['resources/css/pages/admin/users.css', 'resources/js/react-users-pilot.js']">
    @if (request()->routeIs('admin.pilot.users.show'))
        <noscript>
            <a class="ui-button ui-button--outline" href="{{ route('admin.users.show', request()->route('user')) }}">{{ __('admin-users.details') }}</a>
        </noscript>
    @else
        <header class="app-shell-page-heading">
            <div class="grid gap-field">
                <x-ui.heading level="1" size="display">{{ __('admin-users.title') }}</x-ui.heading>
                <x-ui.text tone="muted">{{ __('admin-users.description') }}</x-ui.text>
            </div>
            <a class="ui-button ui-button--outline" href="{{ route('admin.users.index') }}">
                {{ __('admin-users.pilot_fallback') }}
            </a>
        </header>
    @endif

    <div id="users-pilot" class="min-w-0"
        data-time-zone="{{ auth()->user()?->preferences?->timezone ?? \App\Support\AccountPreferences::defaultTimezone() }}"></div>
</x-pages::workspace.components.admin-shell>
