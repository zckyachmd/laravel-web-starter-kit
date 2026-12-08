@props(['context'])

@if (count($context['options'] ?? []) > 1)
    <details class="app-shell-utility app-shell-context-switcher">
        <summary aria-label="{{ $context['label'] }}: {{ $context['current'] }}">
            <x-ui.icon :name="$context['icon'] ?? 'layers'" />
            <span class="app-shell-context-switcher__name">{{ $context['current'] }}</span>
            <x-ui.icon name="chevron-down" size="sm" class="app-shell-context-switcher__chevron" />
        </summary>
        <div class="app-shell-utility__surface">
            <strong class="app-shell-context-switcher__label">{{ $context['label'] }}</strong>
            @foreach ($context['options'] as $option)
                <a class="app-shell-menu-row" href="{{ $option['url'] }}" @if ($option['current'] ?? false) aria-current="true" @endif>
                    <span>{{ $option['label'] }}</span>
                    @if ($option['current'] ?? false)
                        <x-ui.icon name="check" size="sm" />
                    @endif
                </a>
            @endforeach
            @isset($context['note'])
                <small class="app-shell-menu-note">{{ $context['note'] }}</small>
            @endisset
        </div>
    </details>
@endif
