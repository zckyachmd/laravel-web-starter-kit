<!doctype html>
@php
    $previewLocale = app()->getLocale();
    $previewBrand = config('app.name');
    $previewBrand = ! $previewBrand || $previewBrand === 'Laravel' ? 'Laravel Web Starter Kit' : $previewBrand;
    $appearanceOptions = [
        'system' => __('design-system.system'),
        'light' => __('design-system.light'),
        'dark' => __('design-system.dark'),
    ];
    $densityOptions = [
        'comfortable' => __('design-system.comfortable'),
        'compact' => __('design-system.compact'),
    ];
    $paletteOptions = [
        'neutral' => __('design-system.palette_neutral'),
        'sand' => __('design-system.palette_sand'),
    ];
    $accentOptions = [
        'zinc' => __('design-system.accent_zinc'),
        'blue' => __('design-system.accent_blue'),
        'violet' => __('design-system.accent_violet'),
        'green' => __('design-system.accent_green'),
        'amber' => __('design-system.accent_amber'),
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
    <script>
        (() => {
            try {
                for (const name of ['appearance', 'density', 'accent', 'palette', 'clock']) {
                    const value = localStorage.getItem(`starter-kit:${name}`);
                    const allowed = document.documentElement.dataset[`${name}Options`].split(' ');

                    if (allowed.includes(value)) {
                        document.documentElement.dataset[name === 'appearance' ? 'theme' : name] = value;
                    }
                }
            } catch {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div data-design-showcase class="min-h-screen bg-background text-foreground">
        <header class="ds-preview-header border-b border-border bg-surface" data-preview-header data-overlay-top-boundary>
            <div class="mx-auto grid min-w-0 max-w-workspace px-page-inline">
                <div class="flex min-w-0 items-center justify-between gap-action py-2">
                    <div class="ds-preview-brand" data-preview-brand>
                        <span class="ds-preview-brand__mark" aria-hidden="true"><x-ui.icon name="sliders" /></span>
                        <div class="min-w-0">
                            <p class="ds-preview-brand__name">{{ $previewBrand }}</p>
                            <x-ui.heading id="catalog-heading" level="1" size="label">{{ __('design-system.catalog.title') }}</x-ui.heading>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-field">
                        <x-ui.button icon="sun" :label="__('design-system.appearance')" :title="__('design-system.appearance')" popovertarget="preview-preferences" aria-controls="preview-preferences" variant="outline" data-preview-appearance />
                        <x-ui.button icon="globe" :label="__('design-system.catalog.language')" :title="__('design-system.catalog.language')" popovertarget="preview-language" aria-controls="preview-language" variant="outline" data-preview-language />
                    </div>
                </div>
                <section id="preview-preferences" popover="auto" class="ds-preview-popover ds-preview-popover--preferences" aria-labelledby="preview-preferences-title" data-preview-popover>
                    <div class="flex items-center justify-between gap-action">
                        <x-ui.heading id="preview-preferences-title" level="2" size="label">{{ __('design-system.preferences') }}</x-ui.heading>
                        <x-ui.button icon="x" :label="__('design-system.close_overlay')" popovertarget="preview-preferences" popovertargetaction="hide" size="sm" variant="ghost" data-preview-preferences-close />
                    </div>
                    <div class="ds-preview-preferences-grid">
                        <div class="grid min-w-0 gap-field">
                            <x-ui.label for="appearance">{{ __('design-system.appearance') }}</x-ui.label>
                            <x-ui.select id="appearance" data-showcase-preference="appearance">
                                @foreach ($appearanceOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>
                        <div class="grid min-w-0 gap-field">
                            <x-ui.label for="density">{{ __('design-system.density') }}</x-ui.label>
                            <x-ui.select id="density" data-showcase-preference="density">
                                @foreach ($densityOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>
                        <div class="grid min-w-0 gap-field">
                            <x-ui.label for="palette">{{ __('design-system.palette') }}</x-ui.label>
                            <x-ui.select id="palette" data-showcase-preference="palette">
                                @foreach ($paletteOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>
                        <div class="grid min-w-0 gap-field">
                            <x-ui.label for="accent">{{ __('design-system.accent') }}</x-ui.label>
                            <x-ui.select id="accent" data-showcase-preference="accent">
                                @foreach ($accentOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-field pt-3">
                        <x-ui.text size="sm" tone="strong" id="clock-format-label">{{ __('design-system.clock_format') }}</x-ui.text>
                        <x-ui.button-group aria-labelledby="clock-format-label">
                            <x-ui.button variant="outline" size="sm" data-clock-format="12" aria-pressed="false">{{ __('design-system.clock_12') }}</x-ui.button>
                            <x-ui.button variant="outline" size="sm" data-clock-format="24" aria-pressed="true">{{ __('design-system.clock_24') }}</x-ui.button>
                        </x-ui.button-group>
                    </div>
                </section>
                <nav id="preview-language" popover="auto" class="ds-preview-popover ds-preview-popover--language" aria-label="{{ __('design-system.catalog.language') }}" data-preview-popover>
                    @foreach (['en' => 'English', 'id' => 'Bahasa Indonesia'] as $locale => $label)
                        <x-ui.button :href="route('dev.design-system', array_replace($query, array_filter(['lang' => $locale, 'category' => $selectedCategory])))"
                            :lang="$locale" :hreflang="$locale" :aria-current="$previewLocale === $locale ? 'true' : null"
                            :trailing-icon="$previewLocale === $locale ? 'check' : null" class="ds-preview-popover__locale" variant="ghost">{{ $label }}</x-ui.button>
                    @endforeach
                </nav>
                <nav aria-label="{{ __('design-system.catalog.quick_links') }}" class="ds-preview-links">
                    <a class="ds-text-link" href="#listing-preview">{{ __('design-system.listings.heading') }}</a>
                    <a class="ds-text-link" href="#primitives-heading">{{ __('design-system.catalog.controls') }}</a>
                    <a class="ds-text-link" href="#date-input-heading">{{ __('date-picker.demo_heading') }}</a>
                    <a class="ds-text-link" href="#card-examples-heading">{{ __('design-system.card_examples') }}</a>
                    <a class="ds-text-link" href="#overlay-examples">{{ __('design-system.overlay_examples') }}</a>
                    <a class="ds-text-link" href="#toast-examples">Toast</a>
                    <a class="ds-text-link" href="#icon-catalog-heading">{{ __('design-system.icon_catalog') }}</a>
                    <a class="ds-text-link" href="#tooltip-example-heading">Tooltip</a>
                </nav>
            </div>
        </header>

        <main class="mx-auto grid min-w-0 max-w-workspace grid-cols-[minmax(0,1fr)] gap-section px-page-inline py-section">
            <div class="grid gap-field">
                <x-ui.text tone="muted" class="max-w-reading">{{ __('design-system.catalog.intro') }}</x-ui.text>
            </div>

            <section aria-labelledby="workspace-heading" class="grid gap-group">
                <div class="grid gap-1">
                    <x-ui.heading id="workspace-heading" level="2" size="title">{{ __('design-system.specimen_title') }}</x-ui.heading>
                    <x-ui.text tone="muted" class="max-w-reading">{{ __('design-system.specimen_subtitle') }}</x-ui.text>
                </div>

                <div data-preview-panel class="rounded-panel border border-border bg-surface">
                    <div class="grid gap-group p-panel sm:grid-cols-[minmax(0,0.75fr)_minmax(0,1fr)]">
                        <div class="grid content-start gap-1">
                            <x-ui.heading level="2" size="subsection">{{ __('design-system.workspace_section') }}</x-ui.heading>
                            <x-ui.text size="sm" tone="muted">{{ __('design-system.workspace_description') }}</x-ui.text>
                        </div>
                        <form id="example-category-form" action="{{ route('dev.design-system') }}" method="get" class="grid content-start gap-field" data-native-form-example>
                            <x-ui.label for="example-category" required>{{ __('design-system.select_label') }}</x-ui.label>
                            <x-ui.select id="example-category" name="category" aria-describedby="example-category-help" required>
                                <option value="">{{ __('design-system.select_placeholder') }}</option>
                                <option value="one" @selected(($selectedCategory ?? null) === 'one')>{{ __('design-system.option_one') }}</option>
                                <option value="two" @selected(($selectedCategory ?? null) === 'two')>{{ __('design-system.option_two') }}</option>
                                <option value="unavailable" disabled>{{ __('design-system.disabled') }}</option>
                            </x-ui.select>
                            <x-ui.text id="example-category-help" size="sm" tone="muted">{{ __('design-system.select_help') }}</x-ui.text>
                        </form>
                        @if (($selectedCategory ?? null) !== null)
                            <x-ui.alert variant="success" id="example-category-result" class="sm:col-span-2">
                                {{ __('design-system.preview_result', ['workspace' => __('design-system.option_'.($selectedCategory === 'one' ? 'one' : 'two'))]) }}
                            </x-ui.alert>
                        @endif
                    </div>

                    <div class="flex flex-col gap-action rounded-b-panel border-t border-border px-panel py-3 sm:flex-row sm:items-center sm:justify-between">
                        <x-ui.text size="xs" tone="muted">{{ __('design-system.specimen_submission_note') }}</x-ui.text>
                        <div class="flex flex-wrap items-center justify-end gap-action sm:shrink-0">
                            <x-ui.button form="example-category-form" type="reset" variant="ghost">{{ __('design-system.reset_selection') }}</x-ui.button>
                            <x-ui.button form="example-category-form" type="submit">{{ __('design-system.submit_selection') }}</x-ui.button>
                        </div>
                    </div>
                </div>
            </section>

            @include('showcase.partials.listings')

            <section aria-labelledby="primitives-heading" class="grid gap-4">
                <div class="grid gap-field">
                    <x-ui.heading id="primitives-heading" level="2" size="title">{{ __('design-system.primitives_section') }}</x-ui.heading>
                    <x-ui.text tone="muted">{{ __('design-system.primitives_description') }}</x-ui.text>
                </div>

                <div class="divide-y divide-border border-y border-border">
                    <div data-primitive-field-states>
                        <div class="grid gap-1 pt-5">
                            <x-ui.heading level="3" size="subsection">{{ __('design-system.reference_fields') }}</x-ui.heading>
                        </div>
                        <div class="grid gap-4 py-5 sm:gap-x-6 sm:grid-cols-2">
                            <div class="grid content-start gap-field">
                                <div class="ds-search-label">
                                    <x-ui.tooltip :label="__('design-system.tooltip_help')" :text="__('design-system.tooltip_copy')" popup-id="tooltip-example">
                                        <x-ui.icon name="info" size="sm" />
                                    </x-ui.tooltip>
                                    <x-ui.label for="example-name" required>{{ __('design-system.name_label') }}</x-ui.label>
                                </div>
                                <x-ui.input id="example-name" autocomplete="name" aria-describedby="example-name-help" required placeholder="{{ __('design-system.name_placeholder') }}" />
                                <x-ui.text id="example-name-help" size="xs" tone="muted" class="mt-0.5">{{ __('design-system.name_help') }}</x-ui.text>
                            </div>
                            <div class="grid content-start gap-field">
                                <x-ui.label for="example-email" required>{{ __('design-system.email_label') }}</x-ui.label>
                                <x-ui.input id="example-email" type="email" value="not-an-email" readonly required :error="__('design-system.validation_required')" />
                                <x-ui.field-error for="example-email">{{ __('design-system.validation_required') }}</x-ui.field-error>
                                <x-ui.text size="xs" tone="muted">{{ __('design-system.catalog.static_error') }}</x-ui.text>
                            </div>
                            <div class="grid content-start gap-field">
                                <x-ui.label for="example-file">{{ __('design-system.file_label') }}</x-ui.label>
                                <x-ui.input type="file" id="example-file" accept=".pdf,.png" aria-describedby="example-file-help" />
                                <x-ui.text id="example-file-help" size="xs" tone="muted">{{ __('design-system.file_help') }}</x-ui.text>
                            </div>
                            <div class="grid content-start gap-field">
                                <x-ui.label for="example-password">{{ __('design-system.password_label') }}</x-ui.label>
                                <x-ui.input type="password" reveal id="example-password" autocomplete="new-password" aria-describedby="example-password-help" />
                                <x-ui.text id="example-password-help" size="xs" tone="muted">{{ __('design-system.password_help') }}</x-ui.text>
                            </div>
                            <div class="grid content-start gap-field">
                                <x-ui.label for="example-notes">{{ __('design-system.textarea_label') }}</x-ui.label>
                                <x-ui.textarea id="example-notes" placeholder="{{ __('design-system.textarea_placeholder') }}" rows="3"></x-ui.textarea>
                            </div>
                            <div class="grid content-start gap-2">
                                <x-ui.heading level="3" size="label">{{ __('design-system.notification_section') }}</x-ui.heading>
                                <label for="example-switch" class="flex min-h-11 items-center justify-between gap-3 text-sm">
                                    <span>{{ __('design-system.switch_label') }}</span>
                                    <x-ui.switch id="example-switch" aria-describedby="example-switch-help" checked />
                                </label>
                                <x-ui.text id="example-switch-help" size="xs" tone="muted">{{ __('design-system.notification_description') }}</x-ui.text>
                            </div>
                            <div class="grid content-start gap-field">
                                <x-ui.label for="disabled-category">{{ __('design-system.disabled_select_label') }}</x-ui.label>
                                <x-ui.select id="disabled-category" disabled>
                                    <option value="unavailable">{{ __('design-system.disabled') }}</option>
                                </x-ui.select>
                            </div>
                        </div>
                    </div>
                    <div class="grid gap-3 py-5 md:grid-cols-[minmax(10rem,0.55fr)_minmax(0,1fr)] md:items-start">
                        <div class="grid gap-1">
                            <x-ui.heading level="3" size="subsection">{{ __('design-system.button_variants') }}</x-ui.heading>
                            <x-ui.text size="sm" tone="muted">{{ __('design-system.button_anatomy_note') }}</x-ui.text>
                        </div>
                        <div class="grid gap-3">
                            <x-ui.button-group :label="__('design-system.button_variants')">
                                <x-ui.button>{{ __('design-system.primary') }}</x-ui.button>
                                <x-ui.button variant="secondary">{{ __('design-system.secondary') }}</x-ui.button>
                                <x-ui.button variant="outline">{{ __('design-system.outline') }}</x-ui.button>
                                <x-ui.button variant="ghost">{{ __('design-system.ghost') }}</x-ui.button>
                                <x-ui.button variant="destructive">{{ __('design-system.destructive') }}</x-ui.button>
                                <x-ui.button variant="link">{{ __('design-system.link') }}</x-ui.button>
                            </x-ui.button-group>
                            <div class="grid gap-field" id="button-icon-examples">
                                <x-ui.text size="sm" strong>{{ __('ui.button_icon_examples') }}</x-ui.text>
                                <div class="flex flex-wrap items-center gap-action">
                                    <x-ui.button leading-icon="plus">{{ __('ui.button_icon_add_example') }}</x-ui.button>
                                    <x-ui.button variant="outline" trailing-icon="chevron-right">{{ __('ui.button_icon_detail_example') }}</x-ui.button>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.button size="sm" variant="outline">{{ __('design-system.small') }}</x-ui.button>
                                <x-ui.button variant="outline">{{ __('design-system.default_size') }}</x-ui.button>
                                <x-ui.button size="lg" variant="outline">{{ __('design-system.large') }}</x-ui.button>
                                <x-ui.button icon="plus" :label="__('design-system.add_item_size', ['size' => strtolower(__('design-system.default_size'))])" variant="outline" />
                                <x-ui.button disabled>{{ __('design-system.disabled') }}</x-ui.button>
                                <x-ui.button loading>{{ __('design-system.pending_example') }}</x-ui.button>
                            </div>
                            <x-ui.text size="xs" tone="muted">{{ __('design-system.catalog.visual_buttons') }}</x-ui.text>
                            <x-ui.text size="xs" tone="muted">{{ __('design-system.pending_note') }}</x-ui.text>
                        </div>
                    </div>

                    <div class="grid gap-3 py-5 md:grid-cols-[minmax(10rem,0.55fr)_minmax(0,1fr)] md:items-start">
                        <div class="grid gap-1">
                            <x-ui.heading id="selection-examples" level="3" size="subsection">{{ __('design-system.selection_states') }}</x-ui.heading>
                            <x-ui.text size="sm" tone="muted">{{ __('design-system.selection_states_description') }}</x-ui.text>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <fieldset class="grid content-start gap-2.5">
                                <legend class="ui-label">{{ __('design-system.checkbox_group') }}</legend>
                                <label for="example-updates" class="flex min-h-11 items-center gap-2.5 text-sm">
                                    <x-ui.checkbox id="example-updates" checked />
                                    <span>{{ __('design-system.checkbox_label') }}</span>
                                </label>
                                <label for="disabled-option" class="flex min-h-11 items-center gap-2.5 text-sm text-muted-foreground">
                                    <x-ui.checkbox id="disabled-option" disabled />
                                    <span>{{ __('design-system.disabled') }}</span>
                                </label>
                            </fieldset>
                            <fieldset class="grid content-start gap-2.5">
                                <legend class="ui-label">{{ __('design-system.radio_group') }}</legend>
                                <label for="visibility-private" class="flex min-h-11 items-center gap-2.5 text-sm">
                                    <x-ui.radio id="visibility-private" name="visibility" value="private" checked />
                                    <span>{{ __('design-system.radio_private') }}</span>
                                </label>
                                <label for="visibility-public" class="flex min-h-11 items-center gap-2.5 text-sm">
                                    <x-ui.radio id="visibility-public" name="visibility" value="public" />
                                    <span>{{ __('design-system.radio_public') }}</span>
                                </label>
                            </fieldset>
                        </div>
                    </div>

                    <div class="grid gap-3 py-5 md:grid-cols-[minmax(10rem,0.55fr)_minmax(0,1fr)] md:items-start">
                        <div class="grid gap-1">
                            <x-ui.heading id="feedback-examples" level="3" size="subsection">{{ __('design-system.feedback') }}</x-ui.heading>
                            <x-ui.text size="sm" tone="muted">{{ __('design-system.feedback_description') }}</x-ui.text>
                        </div>
                        <div class="grid gap-4 lg:grid-cols-2">
                            <div class="grid content-start gap-3">
                                <div class="flex flex-wrap gap-2">
                                    <x-ui.badge variant="outline">{{ __('design-system.outline') }}</x-ui.badge>
                                    <x-ui.badge>{{ __('design-system.badge_default') }}</x-ui.badge>
                                    <x-ui.badge variant="success">{{ __('design-system.badge_success') }}</x-ui.badge>
                                    <x-ui.badge variant="warning">{{ __('design-system.badge_warning') }}</x-ui.badge>
                                    <x-ui.badge variant="danger">{{ __('design-system.badge_danger') }}</x-ui.badge>
                                    <x-ui.badge variant="info">{{ __('design-system.badge_info') }}</x-ui.badge>
                                </div>
                                <div class="flex flex-wrap items-center gap-3">
                                    <x-ui.avatar name="Ayu Pratama" size="md">AP</x-ui.avatar>
                                    <x-ui.avatar :name="__('design-system.catalog.avatar_image')" src="{{ asset('images/design-system-avatar.svg') }}" size="md">AM</x-ui.avatar>
                                    <x-ui.avatar :name="__('design-system.catalog.avatar_fallback')" src="data:image/png;base64,AA==" size="md">MN</x-ui.avatar>
                                    <div class="grid gap-0.5">
                                        <x-ui.text tone="strong">{{ __('design-system.avatar_name') }}</x-ui.text>
                                        <x-ui.text size="sm" tone="muted">{{ __('design-system.avatar_description') }}</x-ui.text>
                                    </div>
                                </div>
                            </div>
                            <div class="grid content-start gap-3">
                                <x-ui.alert variant="info"><x-ui.text size="sm">{{ __('design-system.alert_info') }}</x-ui.text></x-ui.alert>
                                <x-ui.alert variant="success"><x-ui.text size="sm">{{ __('design-system.alert_success') }}</x-ui.text></x-ui.alert>
                                <x-ui.alert variant="warning">{{ __('design-system.alert_warning') }}</x-ui.alert>
                                <x-ui.alert variant="danger">{{ __('design-system.alert_danger') }}</x-ui.alert>
                                <div class="flex items-center gap-3 py-1">
                                    <x-ui.spinner label="{{ __('design-system.loading') }}" />
                                    <x-ui.text size="sm" tone="muted">{{ __('design-system.loading') }}</x-ui.text>
                                </div>
                                <div class="grid max-w-sm gap-2" aria-hidden="true">
                                    <x-ui.skeleton class="max-w-40" />
                                    <x-ui.skeleton class="max-w-64" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section aria-labelledby="locale-heading" class="grid gap-4">
                <div class="grid gap-field">
                    <x-ui.heading id="locale-heading" level="2" size="title">{{ __('design-system.locale_examples') }}</x-ui.heading>
                    <x-ui.text tone="muted">{{ __('design-system.locale_description') }}</x-ui.text>
                </div>
                <div class="grid gap-5 sm:grid-cols-2 sm:gap-7">
                    <div lang="en" class="grid content-start gap-2">
                        <x-ui.badge variant="outline" class="w-fit">English</x-ui.badge>
                        <x-ui.label>{{ __('design-system.long_label', [], 'en') }}</x-ui.label>
                        <x-ui.text size="sm" tone="muted">{{ __('design-system.long_translation', [], 'en') }}</x-ui.text>
                    </div>
                    <div lang="id" class="grid content-start gap-2">
                        <x-ui.badge variant="outline" class="w-fit">Bahasa Indonesia</x-ui.badge>
                        <x-ui.label>{{ __('design-system.long_label', [], 'id') }}</x-ui.label>
                        <x-ui.text size="sm" tone="muted">{{ __('design-system.long_translation', [], 'id') }}</x-ui.text>
                    </div>
                </div>
            </section>

            <div class="grid items-start gap-group lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
                <section aria-labelledby="searchable-select-heading" class="grid gap-field">
                    <x-ui.heading id="searchable-select-heading" level="2" size="section">{{ __('ui.select_demo_heading') }}</x-ui.heading>
                    <form method="get" action="{{ route('dev.design-system') }}" class="grid max-w-sm gap-field">
                        <x-ui.label for="example-searchable-team">{{ __('ui.select_demo_label') }}</x-ui.label>
                        <x-ui.select id="example-searchable-team" name="team" searchable>
                            <option value="">{{ __('ui.select_demo_all') }}</option>
                            <optgroup label="{{ __('ui.select_demo_operations') }}">
                                <option value="design" @selected(request()->query('team') === 'design')>Design Ops</option>
                                <option value="cafe" @selected(request()->query('team') === 'cafe')>Café Ops</option>
                                <option value="field" @selected(request()->query('team') === 'field')>Field Research</option>
                            </optgroup>
                            <optgroup label="{{ __('ui.select_demo_archive') }}">
                                <option value="archived" disabled>Archived Workspaces</option>
                            </optgroup>
                        </x-ui.select>
                        <x-ui.button type="submit" variant="secondary">{{ __('ui.select_demo_submit') }}</x-ui.button>
                    </form>
                </section>

                <section aria-labelledby="date-input-heading" class="grid min-w-0 gap-field">
                    <x-ui.heading id="date-input-heading" level="2" size="section">{{ __('date-picker.demo_heading') }}</x-ui.heading>
                    <x-ui.text size="sm" tone="muted">{{ __('design-system.catalog.date_explain') }}</x-ui.text>
                    <form method="get" action="{{ route('dev.design-system') }}#date-input-heading" class="grid min-w-0 gap-group">
                        <input type="hidden" name="date_specimen" value="1">
                        @foreach ($query as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        <div class="grid min-w-0 items-start gap-group sm:grid-cols-2">
                            <x-ui.date-picker id="example-date" name="example_date" :label="__('date-picker.demo_date')" :value="$dateValues['example_date']" min="2026-01-01" max="2027-12-31" />
                            <div class="grid min-w-0 gap-field sm:col-span-2 sm:row-start-2">
                                <x-ui.date-picker mode="datetime-local" seconds id="example-date-time" name="example_date_time" :label="__('date-picker.demo_date_time')" :value="$dateValues['example_date_time']" />
                                <div class="grid gap-field">
                                    <x-ui.label for="example-date-time-timezone">{{ __('date-picker.timezone') }}</x-ui.label>
                                    <x-ui.select id="example-date-time-timezone" name="example_date_time_zone" searchable>
                                        <option value="">{{ __('date-picker.choose_timezone') }}</option>
                                        @foreach ($timezones as $timezone)
                                            <option value="{{ $timezone }}" @selected($dateValues['example_date_time_zone'] === $timezone)>{{ str_replace('_', ' ', $timezone) }}</option>
                                        @endforeach
                                    </x-ui.select>
                                </div>
                            </div>
                            <div class="grid min-w-0 content-start gap-field">
                                <x-ui.label for="example-time">{{ __('date-picker.time') }}</x-ui.label>
                                <x-ui.time-picker id="example-time" name="example_time" seconds :value="$dateValues['example_time']" />
                            </div>
                        </div>
                        <div><x-ui.button type="submit" variant="secondary">{{ __('design-system.catalog.show_payload') }}</x-ui.button></div>
                    </form>
                    @if ($dateSpecimen)
                        <div id="date-preview-payload" class="grid gap-field">
                            <x-ui.text size="sm" strong>{{ __('design-system.catalog.submitted_values') }}</x-ui.text>
                            <pre class="ds-catalog-code"><code>{{ json_encode($dateValues, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                        </div>
                    @endif
                    <details class="grid gap-field">
                        <summary class="ui-disclosure-label">{{ __('design-system.catalog.additional_states') }}</summary>
                        <div class="mt-3 grid items-start gap-group sm:grid-cols-2">
                            <x-ui.date-picker id="example-disabled-date" name="disabled_date" :label="__('design-system.catalog.disabled_date')" value="2026-11-04" disabled />
                            <x-ui.date-picker id="example-invalid-date" name="invalid_date" :label="__('design-system.catalog.invalid_date')" :error="__('design-system.catalog.date_error')" required />
                            <div class="grid min-w-0 gap-field sm:col-span-2">
                                <x-ui.label for="example-minute-time">{{ __('design-system.catalog.minute_time') }}</x-ui.label>
                                <x-ui.time-picker id="example-minute-time" value="09:30" />
                            </div>
                        </div>
                    </details>
                </section>
            </div>

            <section aria-labelledby="card-examples-heading" class="grid gap-field">
                <x-ui.heading id="card-examples-heading" level="2" size="section">{{ __('design-system.card_examples') }}</x-ui.heading>
                <div class="grid items-start gap-group sm:grid-cols-2">
                    <x-composite.card :title="__('design-system.card_workspace')" :level="3">
                        <x-ui.text tone="muted">{{ __('design-system.listings.fixture_description') }}</x-ui.text>
                        <x-ui.badge variant="success" class="w-fit">{{ __('design-system.listings.active') }}</x-ui.badge>
                    </x-composite.card>
                    <x-composite.card :title="__('design-system.collapsible_card_workspace')" collapsible open>
                        <dl class="grid gap-field">
                            <div><dt class="ui-label">{{ __('design-system.listings.name') }}</dt><dd>Design Ops</dd></div>
                            <div><dt class="ui-label">{{ __('design-system.listings.status') }}</dt><dd><x-ui.badge variant="success">{{ __('design-system.listings.active') }}</x-ui.badge></dd></div>
                        </dl>
                    </x-composite.card>
                </div>
            </section>

            @include('showcase.partials.component-state-examples')

            <x-composite.card :title="__('design-system.overlay_examples')" id="overlay-examples">
                <div class="flex flex-wrap gap-field">
                    @foreach (['sm', 'md', 'lg', '2lg', 'fullscreen'] as $size)
                        <x-ui.button :href="route('dev.design-system', $query + ['overlay' => 'modal', 'overlay_size' => $size]).'#overlay-examples'" :id="'overlay-modal-'.$size" data-preview-overlay="modal" :data-preview-size="$size" aria-haspopup="dialog" variant="outline">
                            {{ __('design-system.overlay_modal') }} · {{ $size }}
                        </x-ui.button>
                    @endforeach
                    <x-ui.button :href="route('dev.design-system', $query + ['overlay' => 'drawer']).'#overlay-examples'" id="overlay-drawer" data-preview-overlay="drawer" aria-haspopup="dialog" variant="outline">
                        {{ __('design-system.overlay_drawer') }}
                    </x-ui.button>
                    <x-ui.button :href="route('dev.design-system', $query + ['overlay' => 'confirm']).'#overlay-examples'" id="overlay-confirm" data-preview-overlay="confirm" aria-haspopup="dialog" variant="outline">
                        {{ __('design-system.overlay_confirm') }}
                    </x-ui.button>
                </div>
                @foreach (['modal', 'drawer', 'confirm'] as $previewVariant)
                    @if ($overlay !== $previewVariant)
                        <template id="preview-overlay-{{ $previewVariant }}">
                    @endif
                    @php($overlayReturnUrl = route('dev.design-system', $query).'#overlay-'.$previewVariant.($previewVariant === 'modal' ? '-'.$overlaySize : ''))
                    <x-composite.dialog :title="__('design-system.overlay_'.$previewVariant.'_title')" :variant="$previewVariant" :size="$overlaySize" :level="3" :label-id="$overlay === $previewVariant ? 'overlay-example-title' : 'overlay-example-'.$previewVariant" :return-url="$overlayReturnUrl" :aria-describedby="$previewVariant === 'confirm' ? 'preview-confirm-description' : null">
                        @if ($previewVariant === 'modal')
                            <x-ui.text tone="muted">{{ __('design-system.listings.session_only') }}</x-ui.text>
                            <form method="post" action="{{ route('dev.design-system.listing-action', $query) }}" class="ds-edit-form" id="overlay-name-form">
                                @csrf
                                <input type="hidden" name="intent" value="save">
                                <input type="hidden" name="id" value="1">
                                <input type="hidden" name="preview_overlay_size" value="{{ $overlaySize }}">
                                @php($overlayError = $overlay === 'modal' ? $errors->previewOverlay->first('name') : '')
                                <div class="grid gap-field">
                                    <x-ui.label for="overlay-workspace-name" required>{{ __('design-system.listings.name') }}</x-ui.label>
                                    <x-ui.input id="overlay-workspace-name" name="name" :value="$overlay === 'modal' ? old('name', 'Design Ops') : 'Design Ops'" maxlength="80" :error="$overlayError" required data-listing-initial />
                                    @if ($overlayError)
                                        <x-ui.field-error for="overlay-workspace-name">{{ $overlayError }}</x-ui.field-error>
                                    @endif
                                </div>
                            </form>
                            <x-slot:footer>
                                <x-ui.button :href="$overlayReturnUrl" variant="outline" data-preview-overlay-cancel>{{ __('design-system.listings.cancel') }}</x-ui.button>
                                <x-ui.button type="submit" form="overlay-name-form">{{ __('design-system.listings.save') }}</x-ui.button>
                            </x-slot:footer>
                        @elseif ($previewVariant === 'drawer')
                            <dl class="grid gap-group">
                                <div><dt class="ui-label">{{ __('design-system.listings.name') }}</dt><dd>Design Ops</dd></div>
                                <div><dt class="ui-label">{{ __('design-system.listings.status') }}</dt><dd><x-ui.badge variant="success">{{ __('design-system.listings.active') }}</x-ui.badge></dd></div>
                                <div><dt class="ui-label">{{ __('design-system.listings.updated') }}</dt><dd><time datetime="2026-11-01">2026-11-01</time></dd></div>
                                <div><dt class="ui-label">{{ __('design-system.listings.description') }}</dt><dd>{{ __('design-system.listings.fixture_description') }}</dd></div>
                            </dl>
                            <x-slot:footer>
                                <x-ui.button :href="$overlayReturnUrl" variant="outline" data-listing-initial data-preview-overlay-cancel>{{ __('design-system.listings.back') }}</x-ui.button>
                                <x-ui.button :href="route('dev.design-system', $query + ['mode' => 'edit', 'row' => 1]).'#listing-preview'">{{ __('design-system.listings.edit') }}</x-ui.button>
                            </x-slot:footer>
                        @else
                            <x-ui.text id="preview-confirm-description">{{ __('design-system.listings.confirm_copy', ['name' => 'Design Ops']) }}</x-ui.text>
                            <form method="post" action="{{ route('dev.design-system.listing-action', $query) }}" id="overlay-delete-form">
                                @csrf
                                <input type="hidden" name="intent" value="delete">
                                <input type="hidden" name="id" value="1">
                            </form>
                            <x-slot:footer>
                                <x-ui.button :href="$overlayReturnUrl" variant="outline" data-preview-overlay-cancel data-listing-initial>{{ __('design-system.listings.cancel') }}</x-ui.button>
                                <x-ui.button type="submit" form="overlay-delete-form" variant="destructive">{{ __('design-system.listings.delete') }}</x-ui.button>
                            </x-slot:footer>
                        @endif
                    </x-composite.dialog>
                    @if ($overlay !== $previewVariant)
                        </template>
                    @endif
                @endforeach
            </x-composite.card>

            <section aria-labelledby="icon-catalog-heading" class="grid gap-field">
                <x-ui.heading id="icon-catalog-heading" level="2" size="section">{{ __('design-system.icon_catalog') }}</x-ui.heading>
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
                        <x-ui.tooltip :label="__('design-system.tooltip_'.$side)" :text="__('design-system.tooltip_'.$side)" :side="$side" text-trigger />
                    @endforeach
                </div>
            </section>

            <footer class="border-t border-border pt-4">
                <x-ui.text size="sm" tone="muted">{{ __('design-system.showcase_footer') }}</x-ui.text>
            </footer>
        </main>
    </div>
</body>
</html>
