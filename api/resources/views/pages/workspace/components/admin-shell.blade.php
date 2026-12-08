@props(['title', 'localeQuery' => [], 'preview' => false, 'contextSwitcher' => null, 'notificationItems' => [], 'accountLinks' => [], 'logoutUrl' => null, 'pageAssets' => []])

@php
    $signedInAccount = $preview ? null : auth()->user();
    $brand = config('app.name');
    $brandLabel = $brand;
    if ($preview && ($brand === 'Laravel' || $brand === 'Workspace')) {
        $brand = 'Laravel Web Starter Kit';
        $brandLabel = 'Starter Kit';
    }

    $homeUrl = route($preview ? 'dev.workspace' : 'dashboard');
    $onDashboardPilot = request()->routeIs('dashboard.pilot');
    $onHelpPilot = request()->routeIs('dashboard.pilot.help');
    $inWorkspacePilot = $onDashboardPilot || $onHelpPilot;
    $helpUrl = route($preview ? 'dev.workspace.help' : ($inWorkspacePilot ? 'dashboard.pilot.help' : 'dashboard.help'));
    $workspaceLinks = [
        ['url' => $inWorkspacePilot ? route('dashboard.pilot') : $homeUrl, 'label' => __('workspace.dashboard'), 'icon' => 'grid', 'current' => $onDashboardPilot || request()->routeIs('dashboard', 'dev.workspace')],
    ];
    $resourceLinks = [];
    if ($preview) {
        $workspaceLinks[] = ['url' => route('dev.workspace.listings'), 'label' => __('workspace-preview.navigation.listing_page'), 'icon' => 'folder', 'current' => request()->routeIs('dev.workspace.listings')];

    }
    $resourceLinks[] = ['url' => $helpUrl, 'label' => __('ui.shell.help'), 'icon' => 'info', 'current' => $onHelpPilot || request()->routeIs('dashboard.help', 'dev.workspace.help')];
    $navigation = [['label' => __('workspace.title'), 'links' => $workspaceLinks]];
    if ($preview) {
        $navigation[] = ['label' => __('workspace.administration'), 'links' => [
            ['label' => __('workspace.users'), 'icon' => 'users'],
            ['label' => __('workspace-preview.navigation.roles'), 'icon' => 'shield'],
            ['label' => __('workspace-preview.navigation.navigation_settings'), 'icon' => 'panel-left'],
            ['label' => __('workspace-preview.navigation.settings'), 'icon' => 'sliders'],
        ]];
        $navigation[] = ['label' => __('workspace-preview.navigation.system'), 'links' => [
            ['url' => $homeUrl.'#workspace-log', 'label' => __('workspace-preview.dashboard.log'), 'icon' => 'activity'],
            ['label' => __('workspace-preview.navigation.backup'), 'icon' => 'archive'],
            ['url' => $helpUrl, 'label' => __('workspace-preview.navigation.guide'), 'icon' => 'book', 'current' => request()->routeIs('dev.workspace.help')],
        ]];
    } else {
        if ($signedInAccount instanceof \App\Models\User && $signedInAccount->exists
            && $signedInAccount->can('access-admin') && $signedInAccount->can(\App\Actions\Access\SyncAccessCatalog::USER_DIRECTORY)) {
            $pilotDirectory = request()->routeIs('admin.pilot.users.index');
            $navigation[] = ['label' => __('workspace.administration'), 'links' => [
                ['url' => route($pilotDirectory ? 'admin.pilot.users.index' : 'admin.users.index'), 'label' => __('workspace.users'), 'icon' => 'users', 'current' => $pilotDirectory || request()->routeIs('admin.users.*')],
            ]];
        }
        $navigation[] = ['label' => __('workspace.resources'), 'links' => $resourceLinks];
    }
    if (! $preview) {
        $accountLinks[] = ['url' => route('account.profile.show'), 'label' => __('account.profile.title'), 'icon' => 'user', 'current' => request()->routeIs('account.profile.*')];
    }
    if (! $preview && \Illuminate\Support\Facades\Route::has('account.security')) {
        $accountLinks[] = ['url' => route('account.security'), 'label' => __('account-security.title'), 'icon' => 'shield'];
    }
    $accountName = $preview ? 'Alya Maulana' : ($signedInAccount?->name ?: __('ui.shell.account'));
    $accountAvatar = $signedInAccount instanceof \App\Models\User && $signedInAccount->exists
        ? $signedInAccount->profile?->avatarUrl() : null;
    $account = [
        'name' => $accountName,
        'avatar' => $accountAvatar,
        'initials' => \Illuminate\Support\Str::of($accountName)->squish()->explode(' ')->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''),
        'description' => __($preview ? 'workspace-preview.navigation.fixture_account' : 'ui.shell.signed_in'),
        'links' => [...$accountLinks, ...$resourceLinks],
        'logout' => $logoutUrl,
        'preview' => $preview,
    ];
    $commands = [];
    foreach ($navigation as $group) {
        foreach ($group['links'] as $link) {
            if (isset($link['url'])) {
                $commands[__('ui.shell.command_navigation')][] = $link + ['meta' => $group['label'], 'queryOnly' => $group['label'] !== __('workspace.title')];
            }
        }
    }
    if ($preview) {
        $commands[__('ui.shell.command_navigation')][] = ['url' => route('dev.design-system'), 'label' => __('workspace-preview.navigation.workbench'), 'icon' => 'grid', 'meta' => __('workspace.resources'), 'queryOnly' => true];
        foreach (['Design Ops', 'Engineering'] as $name) {
            $commands[__('workspace.title')][] = ['url' => route('dev.workspace.listings', ['q' => $name]), 'label' => $name, 'icon' => 'folder', 'meta' => __('workspace-preview.listings.active')];
        }
    }
    if ($preview) {
        $contexts = ['design-ops' => 'Design Ops', 'engineering' => 'Engineering'];
        $requested = request()->query->all()['preview_context'] ?? null;
        $activeContext = is_string($requested) && isset($contexts[$requested]) ? $requested : 'design-ops';
        $switchUrl = fn (string $key) => request()->url().'?'.http_build_query(array_replace($localeQuery, [
            'lang' => app()->getLocale(), 'preview_context' => $key,
        ]));
        $contextSwitcher ??= [
            'label' => __('workspace.title'),
            'current' => $contexts[$activeContext],
            'icon' => 'layers',
            'note' => __('workspace-preview.shell.context'),
            'options' => array_map(fn (string $key): array => [
                'label' => $contexts[$key], 'url' => $switchUrl($key), 'current' => $key === $activeContext,
            ], array_keys($contexts)),
        ];
        $localeQuery['preview_context'] = $activeContext;
        $detailUrl = fn (int $row): string => route('dev.workspace.listings', ['mode' => 'detail', 'row' => $row]);
        $notifications = [
            ['access', 'workspace-preview.notifications.category_access', 'shield', '2026-12-04T10:24:00+07:00', $detailUrl(2), true],
            ['design', 'workspace.title', 'folder', '2026-12-04T09:19:00+07:00', $detailUrl(1), true],
            ['library', 'workspace-preview.notifications.category_documents', 'book', '2026-12-03T16:42:00+07:00', $detailUrl(4), true],
            ['research', 'workspace.title', 'archive', '2026-12-03T14:05:00+07:00', $detailUrl(3), false],
            ['support', 'workspace-preview.notifications.category_support', 'info', '2026-12-02T15:31:00+07:00', $detailUrl(5), false],
            ['release', 'workspace.title', 'folder', '2026-12-02T11:08:00+07:00', $detailUrl(10), false],
            ['maintenance', 'workspace-preview.navigation.system', 'clock', '2026-12-01T18:00:00+07:00', null, false],
            ['digest', 'workspace-preview.navigation.system', 'activity', '2026-12-01T09:00:00+07:00', $homeUrl.'#workspace-log', false],
        ];
        $notificationItems = array_map(function (array $notification): array {
            [$event, $category, $icon, $datetime, $url, $unread] = $notification;

            return [
                'id' => $event,
                'label' => __("workspace-preview.notifications.alert_{$event}"),
                'description' => __('workspace-preview.notifications.alert_'.$event.'_detail'),
                'category' => __($category),
                'icon' => $icon,
                'datetime' => $datetime,
                'timeLabel' => \Illuminate\Support\Carbon::parse($datetime)->locale(app()->getLocale())->translatedFormat('j M · H:i'),
                'url' => $url,
                'unread' => $unread,
            ];
        }, $notifications);
    }
    $localeUrl = fn (string $locale) => request()->url().'?'.http_build_query(array_replace($localeQuery, ['lang' => $locale]));
@endphp

<x-layouts::admin
    :$title :$brand :$navigation :$commands :$account :$preview :$contextSwitcher :$notificationItems
    :page-assets="$preview ? [...$pageAssets, 'resources/js/pages/workspace/shell-preview.js'] : $pageAssets"
    :home-url="$homeUrl" :help-url="$helpUrl" :$brandLabel
    :brand-description="$preview ? __('workspace-preview.navigation.admin_console') : null"
    appearance
>
    <x-slot:utilities>
        @if ($preview)
            <x-layouts::admin.components.language-menu :urls="['id' => $localeUrl('id'), 'en' => $localeUrl('en')]" />
        @endif
        <x-ui.button variant="ghost" class="app-shell-appearance-toggle" :label="__('ui.shell.command_theme')"
            aria-pressed="false" data-shell-appearance hidden>
            <x-ui.icon name="sun" class="app-shell-theme-light" />
            <x-ui.icon name="moon" class="app-shell-theme-dark" />
            <span class="app-shell-utility__label" aria-hidden="true">{{ __('ui.appearance') }}</span>
        </x-ui.button>
    </x-slot:utilities>

    {{ $slot }}
</x-layouts::admin>
