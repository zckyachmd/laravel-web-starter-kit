<x-pages::workspace.components.admin-shell :logout-url="route('logout')" :title="__('admin-users.details')" :locale-query="$query">
    <div class="grid min-w-0 gap-group">
        <x-ui.button :href="route('admin.users.index', $query)" variant="ghost" leading-icon="chevron-left" class="justify-self-start">
            {{ __('admin-users.back') }}
        </x-ui.button>
        <header class="app-shell-page-heading">
            <div class="grid min-w-0 gap-field">
                <x-ui.heading level="1" size="display" class="break-words">{{ $member->name }}</x-ui.heading>
                <x-ui.text tone="muted">{{ __('admin-users.details') }}</x-ui.text>
            </div>
            <x-ui.badge :variant="$member->is_active ? 'success' : 'outline'">{{ __($member->is_active ? 'admin-users.active' : 'admin-users.inactive') }}</x-ui.badge>
        </header>
        <x-composite.card :title="__('admin-users.account')">
            <dl class="grid gap-group sm:grid-cols-2">
                <div class="grid min-w-0 gap-field">
                    <dt class="text-sm font-semibold">{{ __('admin-users.email') }}</dt>
                    <dd class="break-all">{{ $member->email }}</dd>
                </div>
                <div class="grid min-w-0 gap-field">
                    <dt class="text-sm font-semibold">{{ __('admin-users.username') }}</dt>
                    <dd class="break-all">{{ $member->username ?: __('admin-users.no_username') }}</dd>
                </div>
                <div class="grid min-w-0 gap-field">
                    <dt class="text-sm font-semibold">{{ __('admin-users.role') }}</dt>
                    <dd>@include('pages.admin.users.components.roles', ['member' => $member])</dd>
                </div>
                <div class="grid min-w-0 gap-field">
                    <dt class="text-sm font-semibold">{{ __('admin-users.last_login') }}</dt>
                    <dd>@include('pages.admin.users.components.last-login', ['member' => $member, 'timeZone' => $timeZone])</dd>
                </div>
            </dl>
        </x-composite.card>
    </div>
</x-pages::workspace.components.admin-shell>
