@php
    $sectionLinks = [
        'dashboard-overview' => __('design-system.dashboard_overview.title'),
        'listing-preview' => __('design-system.catalog.nav_workspace'),
        'primitives-heading' => __('design-system.catalog.controls'),
        'date-input-heading' => __('design-system.catalog.nav_datetime'),
        'card-examples-heading' => __('design-system.cards.card_examples'),
        'overlay-examples' => __('design-system.catalog.nav_dialogs'),
        'toast-examples' => 'Toast',
        'icon-catalog-heading' => __('design-system.foundations.icon_catalog'),
        'tooltip-example-heading' => 'Tooltip',
    ];
@endphp

<header class="ds-preview-header border-b border-border bg-surface" data-preview-header data-overlay-top-boundary>
    <div class="ds-preview-topbar mx-auto max-w-workspace px-page-inline" data-preview-topbar>
        <div class="ds-preview-brand" data-preview-brand>
            <span class="ds-preview-brand__mark" aria-hidden="true"><x-ui.icon name="sliders" /></span>
            <div class="min-w-0">
                <p class="ds-preview-brand__name">{{ $previewBrand }}</p>
                <x-ui.heading id="catalog-heading" level="1" size="label">{{ __('design-system.catalog.title') }}</x-ui.heading>
            </div>
        </div>
        <nav aria-label="{{ __('design-system.catalog.quick_links') }}" class="ds-preview-links" data-preview-inline-sections>
            @foreach ($sectionLinks as $target => $label)
                <a class="ds-text-link" href="#{{ $target }}">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="ds-preview-actions flex shrink-0 items-center gap-field" data-preview-header-actions>
            <x-ui.button icon="menu" :label="__('design-system.catalog.quick_links')" popovertarget="preview-sections" aria-controls="preview-sections" variant="outline" data-preview-sections-trigger />
            <x-ui.button icon="sun" :label="__('ui.appearance')" :title="__('ui.appearance')" popovertarget="preview-preferences" aria-controls="preview-preferences" variant="outline" data-preview-appearance />
            <x-ui.button icon="globe" :label="__('ui.language')" :title="__('ui.language')" popovertarget="preview-language" aria-controls="preview-language" variant="outline" data-preview-language />
        </div>
        <nav id="preview-sections" popover="auto" class="ds-preview-popover ds-preview-popover--sections" aria-label="{{ __('design-system.catalog.quick_links') }}" data-preview-popover data-preview-sections>
            @foreach ($sectionLinks as $target => $label)
                <x-ui.button :href="'#'.$target" class="ds-preview-popover__locale" variant="ghost">{{ $label }}</x-ui.button>
            @endforeach
        </nav>
        <section id="preview-preferences" popover="auto" class="ds-preview-popover ds-preview-popover--preferences" aria-labelledby="preview-preferences-title" data-preview-popover>
            <div class="flex items-center justify-between gap-action">
                <x-ui.heading id="preview-preferences-title" level="2" size="label">{{ __('design-system.appearance.preferences') }}</x-ui.heading>
                <x-ui.button icon="x" :label="__('ui.close_overlay')" popovertarget="preview-preferences" popovertargetaction="hide" size="sm" variant="ghost" data-preview-preferences-close />
            </div>
            <div class="ds-preview-preferences-grid">
                <div class="grid min-w-0 gap-field">
                    <x-ui.label for="appearance">{{ __('ui.appearance') }}</x-ui.label>
                    <x-ui.select id="appearance" data-showcase-preference="appearance">
                        @foreach ($appearanceOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div class="grid min-w-0 gap-field">
                    <x-ui.label for="density">{{ __('design-system.appearance.density') }}</x-ui.label>
                    <x-ui.select id="density" data-showcase-preference="density">
                        @foreach ($densityOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div class="grid min-w-0 gap-field">
                    <x-ui.label for="palette">{{ __('design-system.appearance.palette') }}</x-ui.label>
                    <x-ui.select id="palette" data-showcase-preference="palette">
                        @foreach ($paletteOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div class="grid min-w-0 gap-field">
                    <x-ui.label for="accent">{{ __('design-system.appearance.accent') }}</x-ui.label>
                    <x-ui.select id="accent" data-showcase-preference="accent">
                        @foreach ($accentOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-field pt-3">
                <x-ui.text size="sm" tone="strong" id="clock-format-label">{{ __('design-system.appearance.clock_format') }}</x-ui.text>
                <div class="flex flex-wrap items-center gap-field" role="group" aria-labelledby="clock-format-label">
                    <x-ui.button variant="outline" size="sm" data-clock-format="12" aria-pressed="false">{{ __('design-system.appearance.clock_12') }}</x-ui.button>
                    <x-ui.button variant="outline" size="sm" data-clock-format="24" aria-pressed="true">{{ __('design-system.appearance.clock_24') }}</x-ui.button>
                </div>
            </div>
        </section>
        <nav id="preview-language" popover="auto" class="ds-preview-popover ds-preview-popover--language" aria-label="{{ __('ui.language') }}" data-preview-popover>
            @foreach (['en' => 'English', 'id' => 'Bahasa Indonesia'] as $locale => $label)
                <x-ui.button :href="route('dev.design-system', array_replace($query, array_filter(['lang' => $locale, 'category' => $selectedCategory])))"
                    :lang="$locale" :hreflang="$locale" :aria-current="$previewLocale === $locale ? 'true' : null"
                    :trailing-icon="$previewLocale === $locale ? 'check' : null" class="ds-preview-popover__locale" variant="ghost">{{ $label }}</x-ui.button>
            @endforeach
        </nav>
    </div>
</header>
