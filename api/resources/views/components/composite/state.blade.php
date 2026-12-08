@props(['title', 'variant' => 'empty', 'presentation' => 'plain', 'level' => 2])

@php
    $variant = in_array($variant, ['empty', 'filtered', 'error', 'forbidden'], true) ? $variant : 'empty';
    $presentation = in_array($presentation, ['plain', 'centered'], true) ? $presentation : 'plain';
@endphp

<div data-state="{{ $variant }}" {{ $attributes->class(['ds-state', 'ds-state--'.$presentation]) }}>
    @isset($icon)<div class="ds-state__icon" aria-hidden="true">{{ $icon }}</div>@endisset
    <div class="ds-state__copy">
        <x-ui.heading :level="$level" size="subsection">{{ $title }}</x-ui.heading>
        {{ $slot }}
    </div>
    @isset($actions)<div class="ds-state__actions">{{ $actions }}</div>@endisset
</div>
