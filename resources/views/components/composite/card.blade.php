@props(['title' => null, 'description' => null])
<section {{ $attributes->class(['ds-card']) }}>
    @if ($title || $description)
        <header class="ds-card__heading">
            @if ($title)<x-ui.heading level="2" size="subsection">{{ $title }}</x-ui.heading>@endif
            @if ($description)<x-ui.text tone="muted" size="sm">{{ $description }}</x-ui.text>@endif
        </header>
    @endif
    {{ $slot }}
</section>
