@props(['title', 'labelId', 'returnUrl', 'variant' => 'modal'])

@php($variant = in_array($variant, ['modal', 'confirm', 'drawer'], true) ? $variant : 'modal')

<section data-listing-overlay data-return-url="{{ $returnUrl }}" data-overlay-variant="{{ $variant }}" aria-labelledby="{{ $labelId }}" {{ $attributes->class(['ds-overlay-panel']) }}>
    <x-ui.heading id="{{ $labelId }}" level="2" size="section">{{ $title }}</x-ui.heading>
    {{ $slot }}
</section>
