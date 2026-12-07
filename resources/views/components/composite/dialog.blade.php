@props(['title', 'labelId', 'returnUrl', 'variant' => 'modal', 'size' => 'md', 'level' => 2, 'preventBackdropDismiss' => false])

@php($size = in_array($size, ['sm', 'md', 'lg', '2lg', 'fullscreen'], true) ? $size : 'md')
@php($variant = in_array($variant, ['modal', 'confirm', 'drawer'], true) ? $variant : 'modal')

<section data-listing-overlay data-return-url="{{ $returnUrl }}" data-overlay-variant="{{ $variant }}" data-overlay-size="{{ $size }}"
    @if ($preventBackdropDismiss) data-overlay-prevent-backdrop-dismiss @endif aria-labelledby="{{ $labelId }}" {{ $attributes->class(['ds-overlay-panel']) }}>
    <div class="ds-overlay-header">
        <x-ui.heading id="{{ $labelId }}" :level="$level" size="subsection">{{ $title }}</x-ui.heading>
        <x-ui.button icon="x" variant="ghost" size="sm" :label="__('ui.close_overlay')" form="{{ $labelId }}-close" type="submit" data-overlay-close hidden />
        <a href="{{ $returnUrl }}" class="ds-text-link" data-overlay-close-fallback>{{ __('ui.close_overlay') }}</a>
    </div>
    <form method="dialog" id="{{ $labelId }}-close" hidden></form>
    <div class="ds-overlay-body">{{ $slot }}</div>
    @isset($footer)
        <footer class="ds-overlay-footer">{{ $footer }}</footer>
    @endisset
</section>
