@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'disabled' => false,
    'loading' => false,
    'href' => null,
    'leadingIcon' => null,
    'trailingIcon' => null,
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

@php($classes = $attributes->class(['ui-button', 'ui-button--'.$variant, 'ui-button--'.$size]))

@if ($href)
    <a @if ($disabled) aria-disabled="true" tabindex="-1" @else href="{{ $href }}" @endif {{ $classes->except($disabled ? ['tabindex'] : []) }}>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $classes }}>
@endif
    @if ($loading)
        <x-ui.spinner decorative class="ui-button__spinner" />
    @elseif ($leadingIcon)
        <x-ui.icon :name="$leadingIcon" class="ui-button__icon" />
    @endif
    {{ $slot }}
    @if ($trailingIcon)
        <x-ui.icon :name="$trailingIcon" class="ui-button__icon" />
    @endif
@if ($href)
    </a>
@else
    </button>
@endif
