@props(['name', 'src' => null, 'alt' => null, 'size' => 'md'])

@php($size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md')

@if ($src)
    <span {{ $attributes->class(['ui-avatar', 'ui-avatar--'.$size]) }}>
        <img src="{{ $src }}" alt="{{ $alt ?? $name }}" loading="lazy" data-ui-avatar-image>
        <span role="img" aria-label="{{ $alt ?? $name }}" data-ui-avatar-fallback hidden>
            <span aria-hidden="true">{{ $slot }}</span>
        </span>
    </span>
@else
    <span role="img" aria-label="{{ $name }}" {{ $attributes->class(['ui-avatar', 'ui-avatar--'.$size]) }}>
        <span aria-hidden="true">{{ $slot }}</span>
    </span>
@endif
