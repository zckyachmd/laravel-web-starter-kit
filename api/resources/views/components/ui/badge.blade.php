@props(['variant' => 'default'])

@php($variant = in_array($variant, ['default', 'outline', 'success', 'warning', 'danger', 'info'], true) ? $variant : 'default')

<span {{ $attributes->class(['ui-badge', 'ui-badge--'.$variant]) }}>{{ $slot }}</span>
