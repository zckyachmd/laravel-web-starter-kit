@props(['label' => null])

<div
    role="group"
    {{ $attributes->class(['ui-button-group'])->merge(['aria-label' => $label]) }}
>
    {{ $slot }}
</div>
