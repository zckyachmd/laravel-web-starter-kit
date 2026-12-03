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
    $accentOptions = [
        'zinc' => __('design-system.accent_zinc'),
        'blue' => __('design-system.accent_blue'),
        'violet' => __('design-system.accent_violet'),
        'green' => __('design-system.accent_green'),
        'amber' => __('design-system.accent_amber'),
    ];
@endphp
<html lang="{{ app()->getLocale() }}" data-theme="system" data-density="comfortable" data-accent="zinc"
    data-appearance-options="{{ implode(' ', array_keys($appearanceOptions)) }}"
    data-density-options="{{ implode(' ', array_keys($densityOptions)) }}"
    data-accent-options="{{ implode(' ', array_keys($accentOptions)) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title>{{ __('design-system.title') }} · {{ config('app.name', 'Workspace') }}</title>
    <script>
        (() => {
            try {
                for (const name of ['appearance', 'density', 'accent']) {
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
            <div class="mx-auto grid max-w-6xl gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(28rem,0.95fr)] lg:items-end lg:px-8">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge variant="outline">{{ __('design-system.development_only') }}</x-ui.badge>
                        <x-ui.badge variant="warning">{{ __('design-system.visual_candidate') }}</x-ui.badge>
                    </div>
                    <x-ui.heading level="1" size="display" class="mt-3">{{ __('design-system.specimen_title') }}</x-ui.heading>
                    <x-ui.text tone="muted" class="mt-2 max-w-2xl">{{ __('design-system.specimen_subtitle') }}</x-ui.text>
                </div>

                <section aria-label="{{ __('design-system.preferences') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <div class="col-span-2 grid min-w-0 gap-1.5 sm:col-span-1">
                        <x-ui.label for="appearance">{{ __('design-system.appearance') }}</x-ui.label>
                        <x-ui.select id="appearance" data-showcase-preference="appearance">
                            @foreach ($appearanceOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="grid min-w-0 gap-1.5">
                        <x-ui.label for="density">{{ __('design-system.density') }}</x-ui.label>
                        <x-ui.select id="density" data-showcase-preference="density">
                            @foreach ($densityOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="grid min-w-0 gap-1.5">
                        <x-ui.label for="accent">{{ __('design-system.accent') }}</x-ui.label>
                        <x-ui.select id="accent" data-showcase-preference="accent">
                            @foreach ($accentOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </section>
            </div>
        </header>

        <main class="mx-auto grid max-w-6xl gap-9 px-4 py-7 sm:px-6 lg:px-8 lg:py-9">
            <section aria-labelledby="workspace-heading" class="grid gap-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                    <div class="grid gap-1.5">
                        <x-ui.heading id="workspace-heading" level="2" size="title">{{ __('design-system.workspace_section') }}</x-ui.heading>
                        <x-ui.text tone="muted" class="max-w-2xl">{{ __('design-system.workspace_description') }}</x-ui.text>
                    </div>
                    <x-ui.badge variant="outline" class="w-fit">{{ __('design-system.preview_data') }}</x-ui.badge>
                </div>

                <div class="rounded-panel border border-border bg-surface shadow-sm">
                    <div class="grid gap-x-7 gap-y-5 p-5 sm:grid-cols-2 sm:p-7">
                        <div class="grid content-start gap-1.5">
                            <x-ui.label for="example-name" required>{{ __('design-system.name_label') }}</x-ui.label>
                            <x-ui.input id="example-name" autocomplete="name" aria-describedby="example-name-help" required placeholder="{{ __('design-system.name_placeholder') }}" />
                            <x-ui.text id="example-name-help" size="xs" tone="muted" class="mt-0.5">{{ __('design-system.name_help') }}</x-ui.text>
                        </div>
                        <form id="example-category-form" action="{{ route('dev.design-system') }}" method="get" class="grid content-start gap-1.5" data-native-form-example>
                            <x-ui.label for="example-category" required>{{ __('design-system.select_label') }}</x-ui.label>
                            <x-ui.select id="example-category" name="category" required>
                                <option value="">{{ __('design-system.select_placeholder') }}</option>
                                <option value="one" @selected(($selectedCategory ?? null) === 'one')>{{ __('design-system.option_one') }}</option>
                                <option value="two" @selected(($selectedCategory ?? null) === 'two')>{{ __('design-system.option_two') }}</option>
                                <option value="unavailable" disabled>{{ __('design-system.disabled') }}</option>
                            </x-ui.select>
                            <x-ui.text size="xs" tone="muted" class="mt-0.5">{{ __('design-system.select_help') }}</x-ui.text>
                            <x-ui.button type="submit" size="sm" class="mt-1 w-fit">{{ __('design-system.submit_selection') }}</x-ui.button>
                        </form>
                        <div class="grid content-start gap-1.5">
                            <x-ui.label for="example-email" required>{{ __('design-system.email_label') }}</x-ui.label>
                            <x-ui.input id="example-email" type="email" value="not-an-email" required :error="__('design-system.validation_required')" />
                            <x-ui.field-error for="example-email">{{ __('design-system.validation_required') }}</x-ui.field-error>
                        </div>
                        <div class="grid content-start gap-1.5">
                            <x-ui.label for="disabled-category">{{ __('design-system.disabled_select_label') }}</x-ui.label>
                            <x-ui.select id="disabled-category" disabled>
                                <option value="unavailable">{{ __('design-system.disabled') }}</option>
                            </x-ui.select>
                        </div>
                        <div class="grid content-start gap-1.5 sm:col-span-2">
                            <x-ui.label for="example-notes">{{ __('design-system.textarea_label') }}</x-ui.label>
                            <x-ui.textarea id="example-notes" placeholder="{{ __('design-system.textarea_placeholder') }}" rows="3"></x-ui.textarea>
                        </div>

                        <fieldset class="grid gap-3 border-t border-border pt-5 sm:col-span-2 sm:grid-cols-[minmax(0,1fr)_minmax(18rem,0.9fr)] sm:items-center">
                            <div class="grid gap-1">
                                <legend class="ui-heading ui-heading--subsection">{{ __('design-system.notification_section') }}</legend>
                                <x-ui.text size="sm" tone="muted">{{ __('design-system.notification_description') }}</x-ui.text>
                            </div>
                            <label for="example-switch" class="flex min-h-11 items-center justify-between gap-4 py-1 text-sm">
                                <span>{{ __('design-system.switch_label') }}</span>
                                <x-ui.switch id="example-switch" checked />
                            </label>
                        </fieldset>

                        <div class="flex flex-col gap-3 border-t border-border pt-5 sm:col-span-2 sm:flex-row sm:items-center sm:justify-between">
                            <x-ui.text size="xs" tone="muted" class="max-w-xl">{{ __('design-system.specimen_submission_note') }}</x-ui.text>
                            <div class="flex flex-wrap gap-2 sm:shrink-0">
                                <x-ui.button form="example-category-form" type="reset" variant="outline">{{ __('design-system.reset_selection') }}</x-ui.button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section aria-labelledby="primitives-heading" class="grid gap-4">
                <div class="grid gap-1.5">
                    <x-ui.heading id="primitives-heading" level="2" size="title">{{ __('design-system.primitives_section') }}</x-ui.heading>
                    <x-ui.text tone="muted">{{ __('design-system.primitives_description') }}</x-ui.text>
                </div>

                <div class="divide-y divide-border border-y border-border">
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
                <div class="grid gap-1.5">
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

            <footer class="border-t border-border pt-4">
                <x-ui.text size="sm" tone="muted">{{ __('design-system.showcase_footer') }}</x-ui.text>
            </footer>
        </main>
    </div>
</body>
</html>
