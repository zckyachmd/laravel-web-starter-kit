@props(['title', 'labelId', 'returnUrl', 'variant' => 'modal', 'size' => 'md', 'level' => 2, 'titleSize' => 'subsection', 'preventBackdropDismiss' => false, 'focusTitle' => false])

@php($size = in_array($size, ['sm', 'md', 'lg', '2lg', 'fullscreen'], true) ? $size : 'md')
@php($variant = in_array($variant, ['modal', 'confirm', 'drawer'], true) ? $variant : 'modal')

<section data-listing-overlay data-return-url="{{ $returnUrl }}" data-overlay-variant="{{ $variant }}" data-overlay-size="{{ $size }}"
    @if ($preventBackdropDismiss) data-overlay-prevent-backdrop-dismiss @endif aria-labelledby="{{ $labelId }}" {{ $attributes->class(['ds-overlay-panel']) }}>
    <div class="ds-overlay-header">
        @isset($eyebrow)
            <div class="grid min-w-0 gap-field">
                {{ $eyebrow }}
                <x-ui.heading id="{{ $labelId }}" :level="$level" :size="$titleSize" :tabindex="$focusTitle ? -1 : null" :data-overlay-initial="$focusTitle ? 'heading' : null">{{ $title }}</x-ui.heading>
            </div>
        @else
            <x-ui.heading id="{{ $labelId }}" :level="$level" :size="$titleSize" :tabindex="$focusTitle ? -1 : null" :data-overlay-initial="$focusTitle ? 'heading' : null">{{ $title }}</x-ui.heading>
        @endisset
        <x-ui.button icon="x" variant="ghost" size="sm" :label="__('ui.close_overlay')" form="{{ $labelId }}-close" type="submit" data-overlay-close hidden />
        <a href="{{ $returnUrl }}" class="ds-text-link" data-overlay-close-fallback>{{ __('ui.close_overlay') }}</a>
        @isset($afterTitle)
            <div class="ds-overlay-header__after">{{ $afterTitle }}</div>
        @endisset
    </div>
    <form method="dialog" id="{{ $labelId }}-close" hidden></form>
    <div class="ds-overlay-body">{{ $slot }}</div>
    @isset($footer)
        <footer class="ds-overlay-footer">{{ $footer }}</footer>
    @endisset
</section>
