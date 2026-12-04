@props(['title', 'variant' => 'empty'])

@php($variant = in_array($variant, ['empty', 'filtered', 'error', 'forbidden'], true) ? $variant : 'empty')

<div data-state="{{ $variant }}" {{ $attributes->class(['ds-state']) }}>
    <x-ui.heading level="2" size="subsection">{{ $title }}</x-ui.heading>
    {{ $slot }}
</div>
