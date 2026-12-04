@props(['title', 'labelId', 'returnUrl', 'variant' => 'modal', 'size' => 'md', 'level' => 2])

@php($size = in_array($size, ['sm', 'md', 'lg', '2lg', 'fullscreen'], true) ? $size : 'md')
@php($variant = in_array($variant, ['modal', 'confirm', 'drawer'], true) ? $variant : 'modal')

<section data-listing-overlay data-return-url="{{ $returnUrl }}" data-overlay-variant="{{ $variant }}" data-overlay-size="{{ $size }}" aria-labelledby="{{ $labelId }}" {{ $attributes->class(['ds-overlay-panel']) }}>
    <div class="ds-overlay-header">
        <x-ui.heading id="{{ $labelId }}" :level="$level" size="subsection">{{ $title }}</x-ui.heading>
        <x-ui.icon-button size="sm" :label="__('design-system.close_overlay')" form="{{ $labelId }}-close" type="submit" data-overlay-close hidden>
            <x-ui.icon name="x" />
        </x-ui.icon-button>
        <a href="{{ $returnUrl }}" class="ds-text-link" data-overlay-close-fallback>{{ __('design-system.close_overlay') }}</a>
    </div>
    <form method="dialog" id="{{ $labelId }}-close" hidden></form>
    <div class="ds-overlay-body">{{ $slot }}</div>
    @isset($footer)
        <footer class="ds-overlay-footer">{{ $footer }}</footer>
    @endisset
</section>
