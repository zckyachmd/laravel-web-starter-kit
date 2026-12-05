@props(['account'])

<details class="app-shell-utility app-shell-account-menu">
    <summary aria-label="{{ __('ui.shell.account') }}: {{ $account['name'] }}">
        <span aria-hidden="true"><x-ui.avatar :name="$account['name']" :src="$account['avatar'] ?? null" size="sm">{{ $account['initials'] }}</x-ui.avatar></span>
        <strong class="app-shell-account-menu__name">{{ $account['name'] }}</strong>
        <x-ui.icon name="chevron-down" size="sm" />
    </summary>
    <div class="app-shell-utility__surface">
        <div class="app-shell-account-menu__identity">
            <strong>{{ $account['name'] }}</strong>
            @isset($account['description'])
                <small>{{ $account['description'] }}</small>
            @endisset
        </div>
        @if ($account['preview'] ?? false)
            <button type="button" class="app-shell-menu-row" aria-haspopup="dialog" aria-controls="workspace-preview-account" data-shell-open="workspace-preview-account" hidden>
                <x-ui.icon name="user" size="sm" /> {{ __('ui.shell.account') }}
            </button>
            <button type="button" class="app-shell-menu-row" aria-haspopup="dialog" aria-controls="workspace-preview-security" data-shell-open="workspace-preview-security" hidden>
                <x-ui.icon name="shield" size="sm" /> {{ __('ui.shell.security') }}
            </button>
        @endif
        @foreach ($account['links'] ?? [] as $link)
            <a class="app-shell-menu-row" href="{{ $link['url'] }}" @if ($link['current'] ?? false) aria-current="page" @endif>
                <x-ui.icon :name="$link['icon']" size="sm" />
                {{ $link['label'] }}
            </a>
        @endforeach
        @if (($account['preview'] ?? false) || ($account['logout'] ?? null))
            <div class="app-shell-account-menu__session-actions">
                <button type="button" class="app-shell-menu-row app-shell-account-menu__sign-out" aria-haspopup="dialog" aria-controls="workspace-sign-out" data-shell-open="workspace-sign-out" hidden>
                    <x-ui.icon name="log-out" size="sm" /> {{ __('ui.shell.sign_out') }}
                </button>
            </div>
        @endif
    </div>
</details>
