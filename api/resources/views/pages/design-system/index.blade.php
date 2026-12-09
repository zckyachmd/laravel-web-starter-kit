<!doctype html>
@php
    $previewLocale = app()->getLocale();
    $previewBrand = config('app.name');
    $previewBrand = ! $previewBrand || $previewBrand === 'Laravel' ? 'Laravel Web Starter Kit' : $previewBrand;
    $appearanceOptions = [
        'system' => __('ui.system'),
        'light' => __('ui.light'),
        'dark' => __('ui.dark'),
    ];
    $densityOptions = [
        'comfortable' => __('design-system.appearance.comfortable'),
        'compact' => __('design-system.appearance.compact'),
    ];
    $paletteOptions = [
        'neutral' => __('design-system.appearance.palette_neutral'),
        'sand' => __('design-system.appearance.palette_sand'),
    ];
    $accentOptions = [
        'zinc' => __('design-system.appearance.accent_zinc'),
        'blue' => __('design-system.appearance.accent_blue'),
        'violet' => __('design-system.appearance.accent_violet'),
        'green' => __('design-system.appearance.accent_green'),
        'amber' => __('design-system.appearance.accent_amber'),
    ];
@endphp
<html lang="{{ app()->getLocale() }}" data-design-preview data-theme="system" data-density="comfortable" data-accent="zinc" data-palette="neutral" data-clock="24"
    data-appearance-options="{{ implode(' ', array_keys($appearanceOptions)) }}"
    data-density-options="{{ implode(' ', array_keys($densityOptions)) }}"
    data-accent-options="{{ implode(' ', array_keys($accentOptions)) }}"
    data-clock-options="24 12"
    data-palette-options="{{ implode(' ', array_keys($paletteOptions)) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title>{{ __('design-system.catalog.title') }} · {{ $previewBrand }}</title>
    @include('partials.head.appearance')
    @include('partials.head.fonts')
    @vite(['resources/css/app.css', 'resources/css/pages/design-system/index.css', 'resources/js/app.js', 'resources/js/pages/design-system/index.js'])
</head>
<body>
    <div data-design-showcase class="min-h-screen bg-background text-foreground">
        @include('pages.design-system.components.topbar')

        <main class="mx-auto grid min-w-0 max-w-workspace grid-cols-[minmax(0,1fr)] gap-section px-page-inline py-section">
            @include('pages.design-system.components.dashboard-overview-example')

            @include('pages.design-system.components.workspace-form-example')

            @include('pages.workspace.components.listings-preview')

            @include('pages.design-system.components.primitive-examples')

            @include('pages.design-system.components.locale-and-date-examples')

            @include('pages.design-system.components.composite-examples')

            <section aria-labelledby="icon-catalog-heading" class="grid gap-field">
                <x-ui.heading id="icon-catalog-heading" level="2" size="section">{{ __('design-system.foundations.icon_catalog') }}</x-ui.heading>
                @php($featuredIcons = ['check', 'plus', 'search', 'calendar', 'clock', 'chevron-down', 'more-vertical', 'x'])
                @php($remainingIcons = array_diff($iconNames, $featuredIcons))
                <ul class="ds-icon-preview">
                    @foreach ($featuredIcons as $name)
                        <li><x-ui.icon :name="$name" /><x-ui.text size="sm">{{ ucfirst(str_replace('-', ' ', $name)) }}</x-ui.text></li>
                    @endforeach
                </ul>
                <details class="grid gap-field">
                    <summary class="ui-disclosure-label">{{ __('design-system.catalog.more_icons') }} ({{ count($remainingIcons) }})</summary>
                    <ul class="ds-icon-preview pt-2">
                        @foreach ($remainingIcons as $name)
                            <li><x-ui.icon :name="$name" /><x-ui.text size="sm">{{ ucfirst(str_replace('-', ' ', $name)) }}</x-ui.text></li>
                        @endforeach
                    </ul>
                </details>
            </section>

            <section aria-labelledby="tooltip-example-heading" class="grid gap-field">
                <x-ui.heading id="tooltip-example-heading" level="2" size="section">Tooltip</x-ui.heading>
                <div class="flex flex-wrap items-center gap-action">
                    @foreach (['top', 'bottom', 'left', 'right'] as $side)
                        <x-ui.tooltip :label="__('design-system.tooltips.tooltip_'.$side)" :text="__('design-system.tooltips.tooltip_'.$side)" :side="$side" text-trigger />
                    @endforeach
                </div>
            </section>

            <footer class="border-t border-border pt-4">
                <x-ui.text size="sm" tone="muted">{{ __('design-system.page.showcase_footer') }}</x-ui.text>
            </footer>
        </main>
    </div>
</body>
</html>
