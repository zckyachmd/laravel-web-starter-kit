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
    $type = in_array($type, ['button', 'submit', 'reset'], true) ? $type : 'button';
    $ariaDisabled = filter_var($attributes->get('aria-disabled'), FILTER_VALIDATE_BOOLEAN);
    $disabled = $disabled || $loading || $ariaDisabled;
    $attributes = $attributes->except('aria-disabled');

    if ($loading) {
        $attributes = $attributes->except('aria-busy')->merge(['aria-busy' => 'true']);
    }
@endphp

<button
    type="{{ $type }}"
    @disabled($disabled)
    {{ $attributes->class(['ui-button', 'ui-button--'.$variant, 'ui-button--'.$size]) }}
>
    @if ($loading)
        <x-ui.spinner decorative class="ui-button__spinner" />
    @endif
    {{ $slot }}
</button>
