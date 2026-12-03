@props(['label', 'variant' => 'ghost', 'size' => 'icon', 'disabled' => false])

<x-ui.button
    :variant="$variant"
    :size="$size"
    :disabled="$disabled"
    {{ $attributes->merge(['aria-label' => $label]) }}
>
    {{ $slot }}
</x-ui.button>
