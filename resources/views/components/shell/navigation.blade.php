@props(['groups'])

<nav aria-label="{{ __('workspace.navigation') }}" {{ $attributes->class('app-shell-nav') }}>
    @foreach ($groups as $group)
        <div class="app-shell-nav__group">
            <p class="app-shell-nav__heading">{{ $group['label'] }}</p>
            <ul>
                @foreach ($group['links'] as $link)
                    <li>
                        <a class="app-shell-nav__link" href="{{ $link['url'] }}" @if ($link['current'] ?? false) aria-current="page" @endif>
                            <x-ui.icon :name="$link['icon']" />
                            <span>{{ $link['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
