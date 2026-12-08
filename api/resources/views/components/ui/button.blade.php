@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'disabled' => false,
    'loading' => false,
    'href' => null,
    'leadingIcon' => null,
    'trailingIcon' => null,
    'icon' => null,
    'label' => null,
])

@php
    $variant = in_array($variant, ['primary', 'secondary', 'outline', 'ghost', 'destructive', 'link', 'back'], true) ? $variant : 'primary';
    $leadingIcon = $variant === 'back' ? ($leadingIcon ?? 'chevron-left') : $leadingIcon;
    $size = in_array($size, ['sm', 'md', 'lg', 'icon'], true) ? $size : 'md';
    $type = in_array($type, ['button', 'submit', 'reset'], true) ? $type : 'button';
    $ariaDisabled = filter_var($attributes->get('aria-disabled'), FILTER_VALIDATE_BOOLEAN);
    $disabled = $disabled || $loading || $ariaDisabled;
    $attributes = $attributes->except('aria-disabled');

    $iconOnly = is_string($icon) && trim($icon) !== '';
    if ($label !== null) {
        $attributes = $attributes->merge(['aria-label' => $label]);
    }
    if ($iconOnly && trim((string) $attributes->get('aria-label')) === ''
        && trim((string) $attributes->get('aria-labelledby')) === '') {
        throw new \InvalidArgumentException('Icon-only buttons require a label or an accessible name.');
    }

    if ($loading) {
        $attributes = $attributes->except('aria-busy')->merge(['aria-busy' => 'true']);
    }
@endphp

@php($classes = $attributes->class(['ui-button', 'ui-button--'.$variant, 'ui-button--'.$size, 'ui-icon-button' => $iconOnly]))

@if ($href)
    <a @if ($disabled) aria-disabled="true" tabindex="-1" @else href="{{ $href }}" @endif {{ $classes->except($disabled ? ['tabindex'] : []) }}>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $classes }}>
@endif
    @if ($loading)
        <x-ui.spinner decorative class="ui-button__spinner" />
    @elseif ($iconOnly)
        <x-ui.icon :name="$icon" class="ui-button__icon" />
    @elseif ($leadingIcon)
        <x-ui.icon :name="$leadingIcon" class="ui-button__icon" />
    @endif
    @unless ($iconOnly)
        @if ($variant === 'back')
            <span class="ui-button__back-label">{{ $slot }}</span>
        @else
            {{ $slot }}
        @endif
        @if ($trailingIcon)
            <x-ui.icon :name="$trailingIcon" class="ui-button__icon" />
        @endif
    @endunless
@if ($href)
    </a>
@else
    </button>
@endif
