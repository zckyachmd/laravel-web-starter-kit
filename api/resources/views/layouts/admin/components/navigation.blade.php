@props(['groups'])

<nav aria-label="{{ __('ui.shell.navigation') }}" {{ $attributes->class('app-shell-nav') }}>
    @foreach ($groups as $group)
        <div class="app-shell-nav__group">
            <p class="app-shell-nav__heading">{{ $group['label'] }}</p>
            <ul>
                @foreach ($group['links'] as $link)
                    <li>
                        @if (isset($link['url']))
                            <a class="app-shell-nav__link" href="{{ $link['url'] }}" @if ($link['current'] ?? false) aria-current="page" @endif>
                                <x-ui.icon :name="$link['icon']" />
                                <span>{{ $link['label'] }}</span>
                            </a>
                        @else
                            <span class="app-shell-nav__link" aria-disabled="true" title="{{ __('workspace-preview.navigation.preview_only') }}">
                                <x-ui.icon :name="$link['icon']" />
                                <span>{{ $link['label'] }}</span>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
