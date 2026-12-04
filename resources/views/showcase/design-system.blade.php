<!doctype html>
@php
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
<html lang="{{ app()->getLocale() }}" data-theme="system" data-density="comfortable" data-accent="zinc" data-palette="neutral"
    data-appearance-options="{{ implode(' ', array_keys($appearanceOptions)) }}"
    data-density-options="{{ implode(' ', array_keys($densityOptions)) }}"
    data-accent-options="{{ implode(' ', array_keys($accentOptions)) }}"
    data-palette-options="{{ implode(' ', array_keys($paletteOptions)) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title>{{ __('design-system.title') }} · {{ config('app.name', 'Workspace') }}</title>
    <script>
        (() => {
            try {
                for (const name of ['appearance', 'density', 'accent', 'palette']) {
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
        <header class="border-b border-border bg-surface">
            <div class="mx-auto flex max-w-workspace flex-wrap items-center gap-x-3 gap-y-1 px-page-inline py-3">
                <x-ui.text size="sm" strong>{{ __('design-system.title') }}</x-ui.text>
                <x-ui.text size="xs" tone="muted">{{ __('design-system.development_only') }}</x-ui.text>
                <a class="ds-text-link ms-auto" href="#listing-preview">{{ __('listings.heading') }}</a>
            </div>
        </header>

        <main class="mx-auto grid max-w-workspace gap-section px-page-inline py-section">
            <section aria-labelledby="workspace-heading" class="grid gap-group">
                <div class="grid gap-1">
                    <x-ui.heading id="workspace-heading" level="1" size="title">{{ __('design-system.specimen_title') }}</x-ui.heading>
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

            <details id="preview-preferences" class="border-y border-border py-2">
                <summary class="ui-disclosure-label min-h-11 cursor-pointer py-3 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring">
                    {{ __('design-system.preferences') }}
                </summary>
                <div class="mt-3 grid grid-cols-2 gap-group md:grid-cols-4">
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
            </details>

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
                                <x-ui.label for="example-name" required>{{ __('design-system.name_label') }}</x-ui.label>
                                <x-ui.input id="example-name" autocomplete="name" aria-describedby="example-name-help" required placeholder="{{ __('design-system.name_placeholder') }}" />
                                <x-ui.text id="example-name-help" size="xs" tone="muted" class="mt-0.5">{{ __('design-system.name_help') }}</x-ui.text>
                            </div>
                            <div class="grid content-start gap-field">
                                <x-ui.label for="example-email" required>{{ __('design-system.email_label') }}</x-ui.label>
                                <x-ui.input id="example-email" type="email" value="not-an-email" required :error="__('design-system.validation_required')" />
                                <x-ui.field-error for="example-email">{{ __('design-system.validation_required') }}</x-ui.field-error>
                            </div>
                            <div class="grid content-start gap-field">
                                <x-ui.label for="example-file">{{ __('design-system.file_label') }}</x-ui.label>
                                <x-ui.file-input id="example-file" accept=".pdf,.png" aria-describedby="example-file-help" />
                                <x-ui.text id="example-file-help" size="xs" tone="muted">{{ __('design-system.file_help') }}</x-ui.text>
                            </div>
                            <div class="grid content-start gap-field">
                                <x-ui.label for="example-password">{{ __('design-system.password_label') }}</x-ui.label>
                                <x-ui.password-input id="example-password" autocomplete="new-password" aria-describedby="example-password-help" />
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
                                    <x-ui.icon-button :label="__('ui.button_icon_info_example')"><x-ui.icon name="info" /></x-ui.icon-button>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.button size="sm" variant="outline">{{ __('design-system.small') }}</x-ui.button>
                                <x-ui.button variant="outline">{{ __('design-system.default_size') }}</x-ui.button>
                                <x-ui.button size="lg" variant="outline">{{ __('design-system.large') }}</x-ui.button>
                                <x-ui.icon-button :label="__('design-system.add_item_size', ['size' => strtolower(__('design-system.default_size'))])" variant="outline">
                                    <x-ui.icon name="plus" />
                                </x-ui.icon-button>
                                <x-ui.button disabled>{{ __('design-system.disabled') }}</x-ui.button>
                                <x-ui.button loading>{{ __('design-system.pending_example') }}</x-ui.button>
                            </div>
                            <x-ui.text size="xs" tone="muted">{{ __('design-system.pending_note') }}</x-ui.text>
                        </div>
                    </div>

                    <div class="grid gap-3 py-5 md:grid-cols-[minmax(10rem,0.55fr)_minmax(0,1fr)] md:items-start">
                        <div class="grid gap-1">
                            <x-ui.heading level="3" size="subsection">{{ __('design-system.selection_states') }}</x-ui.heading>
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
                            <x-ui.heading level="3" size="subsection">{{ __('design-system.feedback') }}</x-ui.heading>
                            <x-ui.text size="sm" tone="muted">{{ __('design-system.feedback_description') }}</x-ui.text>
                        </div>
                        <div class="grid gap-4 lg:grid-cols-2">
                            <div class="grid content-start gap-3">
                                <div class="flex flex-wrap gap-2">
                                    <x-ui.badge>{{ __('design-system.badge_default') }}</x-ui.badge>
                                    <x-ui.badge variant="success">{{ __('design-system.badge_success') }}</x-ui.badge>
                                    <x-ui.badge variant="warning">{{ __('design-system.badge_warning') }}</x-ui.badge>
                                    <x-ui.badge variant="danger">{{ __('design-system.badge_danger') }}</x-ui.badge>
                                    <x-ui.badge variant="info">{{ __('design-system.badge_info') }}</x-ui.badge>
                                </div>
                                <div class="flex items-center gap-3">
                                    <x-ui.avatar name="Ayu Pratama" size="md">AP</x-ui.avatar>
                                    <div class="grid gap-0.5">
                                        <x-ui.text tone="strong">{{ __('design-system.avatar_name') }}</x-ui.text>
                                        <x-ui.text size="sm" tone="muted">{{ __('design-system.avatar_description') }}</x-ui.text>
                                    </div>
                                </div>
                            </div>
                            <div class="grid content-start gap-3">
                                <x-ui.alert variant="info"><x-ui.text size="sm">{{ __('design-system.alert_info') }}</x-ui.text></x-ui.alert>
                                <x-ui.alert variant="success"><x-ui.text size="sm">{{ __('design-system.alert_success') }}</x-ui.text></x-ui.alert>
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

            <section aria-labelledby="date-input-heading" class="grid gap-field">
                <x-ui.heading id="date-input-heading" level="2" size="section">{{ __('date-picker.demo_heading') }}</x-ui.heading>
                <div class="grid gap-group sm:grid-cols-2">
                    <x-ui.date-picker id="example-date" name="example_date" :label="__('date-picker.demo_date')" value="2026-11-04" />
                    <x-ui.date-picker mode="datetime-local" id="example-date-time" name="example_date_time" :label="__('date-picker.demo_date_time')" value="2026-11-04T09:30" />
                </div>
            </section>

            <footer class="border-t border-border pt-4">
                <x-ui.text size="sm" tone="muted">{{ __('design-system.showcase_footer') }}</x-ui.text>
            </footer>
        </main>
    </div>
</body>
</html>
