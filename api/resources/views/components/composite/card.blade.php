@props(['title' => null, 'description' => null, 'collapsible' => false, 'open' => false, 'level' => 2])

@if ($collapsible)
    <details {{ $attributes->class(['ds-card', 'ds-card--collapsible']) }} @if ($open) open @endif>
        <summary class="ds-card__summary">
            <span>{{ $title }}</span>
            <x-ui.icon name="chevron-down" size="sm" />
        </summary>
        <div class="ds-card__body">
            @if ($description)<x-ui.text tone="muted" size="sm">{{ $description }}</x-ui.text>@endif
            {{ $slot }}
        </div>
    </details>
@else
    <section {{ $attributes->class(['ds-card']) }}>
        @if ($title || $description)
            <header class="ds-card__heading">
                @if ($title)<x-ui.heading :level="$level" size="subsection">{{ $title }}</x-ui.heading>@endif
                @if ($description)<x-ui.text tone="muted" size="sm">{{ $description }}</x-ui.text>@endif
            </header>
        @endif
        {{ $slot }}
    </section>
@endif
