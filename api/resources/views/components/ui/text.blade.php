@props(['size' => 'base', 'tone' => 'default'])

@php
    $size = in_array($size, ['xs', 'sm', 'base', 'lg'], true) ? $size : 'base';
    $tone = in_array($tone, ['default', 'muted', 'strong'], true) ? $tone : 'default';
@endphp

<p {{ $attributes->class(['ui-text', 'ui-text--'.$size, 'ui-text--'.$tone]) }}>{{ $slot }}</p>
