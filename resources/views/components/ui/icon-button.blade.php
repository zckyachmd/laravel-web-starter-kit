@props(['label', 'variant' => 'ghost', 'size' => 'md', 'disabled' => false, 'href' => null])

@php
    $variant = in_array($variant, ['primary', 'secondary', 'outline', 'ghost', 'destructive', 'link'], true) ? $variant : 'ghost';
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
@endphp

<x-ui.button
    :variant="$variant"
    :size="$size"
    :disabled="$disabled"
    :href="$href"
    {{ $attributes->class(['ui-icon-button'])->merge(['aria-label' => $label]) }}
>
    {{ $slot }}
</x-ui.button>
