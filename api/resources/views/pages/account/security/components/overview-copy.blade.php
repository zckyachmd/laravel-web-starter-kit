@props(['feature', 'title', 'description', 'headingId' => null, 'pilot' => false])

<div @if ($pilot) id="security-copy-{{ $feature }}-fallback" @endif class="grid min-w-0 gap-field">
    <x-ui.heading :id="$headingId" level="2" size="subsection">{{ $title }}</x-ui.heading>
    <x-ui.text tone="muted" size="sm">{{ $description }}</x-ui.text>
</div>
@if ($pilot)
    <div hidden data-security-overview-copy="security-copy-{{ $feature }}-fallback"></div>
@endif
