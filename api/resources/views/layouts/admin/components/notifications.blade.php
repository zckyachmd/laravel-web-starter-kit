@props(['items', 'previewReadActions' => false])

@php($hasUnread = collect($items)->contains(fn (array $item): bool => $item['unread'] ?? false))

<details class="app-shell-utility app-shell-notification-menu"
    @if ($previewReadActions)
        data-preview-notifications
        data-unread-message="{{ __('ui.shell.notification_unread') }}"
        data-all-read-message="{{ __('ui.shell.notifications_all_read') }}"
    @endif
>
    <summary data-notification-label="{{ __('ui.shell.notifications') }}"
        aria-label="{{ __('ui.shell.notifications') }}{{ $hasUnread ? ' · '.__('ui.shell.notification_unread') : '' }}">
        <x-ui.icon name="bell" />
        @if ($hasUnread)<span class="app-shell-notification-menu__indicator" aria-hidden="true"></span>@endif
    </summary>
    <div class="app-shell-utility__surface">
        <div class="app-shell-account-menu__identity app-shell-notification-menu__heading">
            <strong tabindex="-1" data-notification-heading>{{ __('ui.shell.notifications') }}</strong>
            @if ($previewReadActions)
                <x-ui.button size="sm" variant="ghost" class="app-shell-notification-menu__mark-all" data-notification-mark-all hidden>
                    {{ __('ui.shell.notifications_mark_all') }}
                </x-ui.button>
            @endif
        </div>
        @if ($previewReadActions)<p class="sr-only" data-notification-status role="status"></p>@endif
        @if (count($items))
            <ul class="app-shell-notification-menu__items">
                @foreach ($items as $item)
                    <li @if ($previewReadActions && ($item['unread'] ?? false)) data-notification-id="{{ $item['id'] }}" @endif>
                        @if (isset($item['url']))
                            <a class="app-shell-notification app-shell-notification-link" href="{{ $item['url'] }}">
                        @else
                            <div class="app-shell-notification">
                        @endif
                            <span class="app-shell-notification__icon">
                                <x-ui.icon :name="$item['icon'] ?? 'bell'" size="sm" />
                            </span>
                            <span class="app-shell-notification__content">
                                <strong>{{ $item['label'] }}</strong>
                                @isset($item['description'])
                                    <span class="app-shell-notification__description">{{ $item['description'] }}</span>
                                @endisset
                                @if (isset($item['category']) || isset($item['timeLabel']))
                                    <span class="app-shell-notification__meta">
                                        @isset($item['category'])<span class="app-shell-notification__category">{{ $item['category'] }}</span>@endisset
                                        @if (isset($item['timeLabel'], $item['datetime']))
                                            <time datetime="{{ $item['datetime'] }}">{{ $item['timeLabel'] }}</time>
                                        @elseif (isset($item['timeLabel']))
                                            <span>{{ $item['timeLabel'] }}</span>
                                        @endif
                                    </span>
                                @endif
                            </span>
                            @if ($item['unread'] ?? false)
                                <span class="app-shell-notification__unread"><span class="sr-only">{{ __('ui.shell.notification_unread') }}</span></span>
                            @endif
                        @if (isset($item['url']))
                            </a>
                        @else
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="app-shell-menu-note">{{ __('ui.shell.no_notifications') }}</p>
        @endif
    </div>
</details>
