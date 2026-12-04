<span class="app-shell-topbar__account" aria-hidden="true">{{ $account['initials'] }}</span>
<span class="app-shell-sidebar__account" title="{{ $account['name'] }}">
    <span>{{ $account['name'] }}</span>
    @isset($account['description'])
        <small>{{ $account['description'] }}</small>
    @endisset
</span>
<details class="app-shell-utility app-shell-profile-menu">
    <summary aria-label="{{ __('workspace.account') }}">
        <x-ui.icon name="more-vertical" size="sm" />
    </summary>
    <div class="app-shell-utility__surface">
        <strong>{{ $account['name'] }}</strong>
        <a class="ds-text-link" href="{{ $helpUrl }}">{{ __('workspace.help') }}</a>
    </div>
</details>
