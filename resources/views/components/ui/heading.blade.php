@props(['level' => 2, 'size' => null])

@php
    $level = in_array((string) $level, ['1', '2', '3', '4', '5', '6'], true) ? (int) $level : 2;
    $size ??= match ($level) {
        1 => 'display',
        2 => 'section',
        3 => 'subsection',
        default => 'label',
    };
    $size = in_array($size, ['display', 'title', 'section', 'subsection', 'label'], true) ? $size : 'section';
@endphp

@if ($level === 1)
    <h1 {{ $attributes->class(['ui-heading', 'ui-heading--'.$size]) }}>{{ $slot }}</h1>
@elseif ($level === 2)
    <h2 {{ $attributes->class(['ui-heading', 'ui-heading--'.$size]) }}>{{ $slot }}</h2>
@elseif ($level === 3)
    <h3 {{ $attributes->class(['ui-heading', 'ui-heading--'.$size]) }}>{{ $slot }}</h3>
@elseif ($level === 4)
    <h4 {{ $attributes->class(['ui-heading', 'ui-heading--'.$size]) }}>{{ $slot }}</h4>
@elseif ($level === 5)
    <h5 {{ $attributes->class(['ui-heading', 'ui-heading--'.$size]) }}>{{ $slot }}</h5>
@else
    <h6 {{ $attributes->class(['ui-heading', 'ui-heading--'.$size]) }}>{{ $slot }}</h6>
@endif
