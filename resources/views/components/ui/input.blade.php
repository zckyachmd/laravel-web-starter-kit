@props(['type' => 'text', 'size' => 'md', 'error' => null])

@php
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $id = $attributes->get('id');
    $describedBy = trim(implode(' ', array_filter([
        $attributes->get('aria-describedby'),
        $error && $id ? $id.'-error' : null,
    ])));
    $invalid = $error ? 'true' : $attributes->get('aria-invalid');
@endphp

<input
    type="{{ $type }}"
    {{ $attributes->except(['aria-invalid', 'aria-describedby'])->class(['ui-input', 'ui-input--'.$size])->merge([
        'aria-invalid' => $invalid,
        'aria-describedby' => $describedBy ?: null,
    ]) }}
>
