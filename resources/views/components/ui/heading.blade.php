@props(['level' => 2])

@php($level = in_array((string) $level, ['1', '2', '3', '4', '5', '6'], true) ? (int) $level : 2)

@if ($level === 1)
    <h1 {{ $attributes->class(['ui-heading', 'ui-heading--1']) }}>{{ $slot }}</h1>
@elseif ($level === 2)
    <h2 {{ $attributes->class(['ui-heading', 'ui-heading--2']) }}>{{ $slot }}</h2>
@elseif ($level === 3)
    <h3 {{ $attributes->class(['ui-heading', 'ui-heading--3']) }}>{{ $slot }}</h3>
@elseif ($level === 4)
    <h4 {{ $attributes->class(['ui-heading', 'ui-heading--4']) }}>{{ $slot }}</h4>
@elseif ($level === 5)
    <h5 {{ $attributes->class(['ui-heading', 'ui-heading--5']) }}>{{ $slot }}</h5>
@else
    <h6 {{ $attributes->class(['ui-heading', 'ui-heading--6']) }}>{{ $slot }}</h6>
@endif
