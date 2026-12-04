@props(['size' => 'md', 'error' => null])

@php($size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md')

<x-ui.input
    type="file"
    :size="$size"
    :error="$error"
    {{ $attributes->except(['type', 'value'])->class(['ui-file-input']) }}
/>
