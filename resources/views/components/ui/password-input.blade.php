@props(['size' => 'md', 'error' => null])

@php($size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md')

<x-ui.input
    type="password"
    :size="$size"
    :error="$error"
    reveal
    {{ $attributes->except(['type', 'reveal']) }}
/>
