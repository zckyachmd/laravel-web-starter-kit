@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'disabled' => false,
    'loading' => false,
])

@php
    $variant = in_array($variant, ['primary', 'secondary', 'outline', 'ghost', 'destructive', 'link'], true) ? $variant : 'primary';
    $size = in_array($size, ['sm', 'md', 'lg', 'icon'], true) ? $size : 'md';
@endphp

<button
    type="{{ $type }}"
    @disabled($disabled || $loading)
    {{ $attributes->class(['ui-button', 'ui-button--'.$variant, 'ui-button--'.$size])->merge(['aria-busy' => $loading ? 'true' : null]) }}
>
    @if ($loading)
        <x-ui.spinner decorative class="ui-button__spinner" />
    @endif
    {{ $slot }}
</button>
