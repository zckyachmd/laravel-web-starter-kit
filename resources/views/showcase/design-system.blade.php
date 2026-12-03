<!doctype html>
<html lang="{{ app()->getLocale() }}" data-theme="system" data-density="comfortable" data-accent="zinc">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title>{{ __('design-system.title') }} · {{ config('app.name', 'Workspace') }}</title>
    <script>
        (() => {
            const choices = {
                appearance: ['light', 'dark', 'system'],
                density: ['comfortable', 'compact'],
                accent: ['zinc', 'blue', 'violet', 'green', 'amber'],
            };

            try {
                for (const [name, allowed] of Object.entries(choices)) {
                    const value = localStorage.getItem(`starter-kit:${name}`);

                    if (allowed.includes(value)) {
                        document.documentElement.dataset[name === 'appearance' ? 'theme' : name] = value;
                    }
                }
            } catch {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/showcase.js'])
</head>
<body>
    <div x-data="designShowcase" class="min-h-screen bg-background text-foreground">
        <header class="border-b border-border bg-topbar text-topbar-foreground">
            <div class="mx-auto flex max-w-7xl flex-col gap-5 px-4 py-5 sm:px-6 lg:flex-row lg:items-end lg:justify-between lg:px-8">
                <div class="min-w-0">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-[0.14em] text-muted-foreground">{{ __('design-system.development_only') }}</p>
                    <x-ui.heading level="1">{{ __('design-system.title') }}</x-ui.heading>
                    <x-ui.text tone="muted" class="mt-2 max-w-2xl">{{ __('design-system.subtitle') }}</x-ui.text>
                </div>

                <section aria-label="{{ __('design-system.preferences') }}" class="grid w-full gap-3 sm:grid-cols-3 lg:w-auto lg:min-w-[34rem]">
                    <div class="grid gap-1.5">
                        <x-ui.label for="appearance">{{ __('design-system.appearance') }}</x-ui.label>
                        <x-ui.select id="appearance" x-model="appearance" x-on:change="setAppearance($event.target.value)">
                            <option value="system">{{ __('design-system.system') }}</option>
                            <option value="light">{{ __('design-system.light') }}</option>
                            <option value="dark">{{ __('design-system.dark') }}</option>
                        </x-ui.select>
                    </div>
                    <div class="grid gap-1.5">
                        <x-ui.label for="density">{{ __('design-system.density') }}</x-ui.label>
                        <x-ui.select id="density" x-model="density" x-on:change="setDensity($event.target.value)">
                            <option value="comfortable">{{ __('design-system.comfortable') }}</option>
                            <option value="compact">{{ __('design-system.compact') }}</option>
                        </x-ui.select>
                    </div>
                    <div class="grid gap-1.5">
                        <x-ui.label for="accent">{{ __('design-system.accent') }}</x-ui.label>
                        <x-ui.select id="accent" x-model="accent" x-on:change="setAccent($event.target.value)">
                            <option value="zinc">{{ __('design-system.accent_zinc') }}</option>
                            <option value="blue">{{ __('design-system.accent_blue') }}</option>
                            <option value="violet">{{ __('design-system.accent_violet') }}</option>
                            <option value="green">{{ __('design-system.accent_green') }}</option>
                            <option value="amber">{{ __('design-system.accent_amber') }}</option>
                        </x-ui.select>
                    </div>
                </section>
            </div>
        </header>

        <main class="mx-auto grid max-w-7xl gap-10 px-4 py-8 sm:px-6 lg:px-8 lg:py-10">
            <section aria-labelledby="foundations-heading" class="grid gap-5">
                <div>
                    <x-ui.heading id="foundations-heading" level="2">{{ __('design-system.foundations') }}</x-ui.heading>
                    <x-ui.text tone="muted" class="mt-1">{{ __('design-system.foundations_description') }}</x-ui.text>
                </div>
                <div class="grid gap-5 rounded-panel border border-border bg-surface p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(15rem,0.8fr)]">
                    <div class="grid content-start gap-4">
                        <x-ui.heading level="3">{{ __('design-system.type_heading') }}</x-ui.heading>
                        <x-ui.heading level="4">{{ __('design-system.type_subheading') }}</x-ui.heading>
                        <x-ui.text>{{ __('design-system.type_body') }}</x-ui.text>
                        <x-ui.text size="sm" tone="muted">{{ __('design-system.type_supporting') }}</x-ui.text>
                        <x-ui.separator />
                        <div class="flex flex-wrap items-center gap-3">
                            <x-ui.icon name="sun" size="lg" label="{{ __('design-system.icon_sun') }}" />
                            <x-ui.icon name="moon" size="md" label="{{ __('design-system.icon_moon') }}" />
                            <x-ui.icon name="monitor" size="sm" label="{{ __('design-system.icon_monitor') }}" />
                            <x-ui.badge variant="outline">{{ __('design-system.focus_visible') }}</x-ui.badge>
                        </div>
                    </div>
                    <div class="grid content-start gap-3 rounded-control bg-muted p-4">
                        <x-ui.text size="sm" tone="strong">{{ __('design-system.token_preview') }}</x-ui.text>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.button>{{ __('design-system.primary_action') }}</x-ui.button>
                            <x-ui.button variant="secondary">{{ __('design-system.secondary_action') }}</x-ui.button>
                        </div>
                        <x-ui.text size="xs" tone="muted">{{ __('design-system.token_preview_description') }}</x-ui.text>
                    </div>
                </div>
            </section>

            <section aria-labelledby="buttons-heading" class="grid gap-5">
                <div>
                    <x-ui.heading id="buttons-heading" level="2">{{ __('design-system.buttons') }}</x-ui.heading>
                    <x-ui.text tone="muted" class="mt-1">{{ __('design-system.buttons_description') }}</x-ui.text>
                </div>
                <div class="grid gap-5 rounded-panel border border-border bg-surface p-5 sm:p-6">
                    <x-ui.button-group :label="__('design-system.button_variants')">
                        <x-ui.button>{{ __('design-system.primary') }}</x-ui.button>
                        <x-ui.button variant="secondary">{{ __('design-system.secondary') }}</x-ui.button>
                        <x-ui.button variant="outline">{{ __('design-system.outline') }}</x-ui.button>
                        <x-ui.button variant="ghost">{{ __('design-system.ghost') }}</x-ui.button>
                        <x-ui.button variant="destructive">{{ __('design-system.destructive') }}</x-ui.button>
                        <x-ui.button variant="link">{{ __('design-system.link') }}</x-ui.button>
                    </x-ui.button-group>
                    <x-ui.separator />
                    <div class="flex flex-wrap items-center gap-3">
                        <x-ui.button size="sm" variant="outline">{{ __('design-system.small') }}</x-ui.button>
                        <x-ui.button>{{ __('design-system.default_size') }}</x-ui.button>
                        <x-ui.button size="lg">{{ __('design-system.large') }}</x-ui.button>
                        <x-ui.icon-button label="{{ __('design-system.add_item') }}" variant="outline">
                            <x-ui.icon name="plus" />
                        </x-ui.icon-button>
                        <x-ui.button disabled>{{ __('design-system.disabled') }}</x-ui.button>
                        <x-ui.button loading>{{ __('design-system.pending_example') }}</x-ui.button>
                    </div>
                    <x-ui.text size="xs" tone="muted">{{ __('design-system.pending_note') }}</x-ui.text>
                </div>
            </section>

            <section aria-labelledby="forms-heading" class="grid gap-5">
                <div>
                    <x-ui.heading id="forms-heading" level="2">{{ __('design-system.forms') }}</x-ui.heading>
                    <x-ui.text tone="muted" class="mt-1">{{ __('design-system.forms_description') }}</x-ui.text>
                </div>
                <div class="grid gap-x-8 gap-y-6 rounded-panel border border-border bg-surface p-5 sm:grid-cols-2 sm:p-6">
                    <div class="grid content-start gap-2">
                        <x-ui.label for="example-name" required>{{ __('design-system.name_label') }}</x-ui.label>
                        <x-ui.input id="example-name" name="name" autocomplete="name" aria-describedby="example-name-help" required placeholder="{{ __('design-system.name_placeholder') }}" />
                        <x-ui.text id="example-name-help" size="xs" tone="muted">{{ __('design-system.name_help') }}</x-ui.text>
                    </div>
                    <div class="grid content-start gap-2">
                        <x-ui.label for="example-search">{{ __('design-system.search_label') }}</x-ui.label>
                        <x-ui.input id="example-search" name="search" type="search" placeholder="{{ __('design-system.search_placeholder') }}" />
                    </div>
                    <div class="grid content-start gap-2">
                        <x-ui.label for="example-email" required>{{ __('design-system.email_label') }}</x-ui.label>
                        <x-ui.input id="example-email" name="email" type="email" value="not-an-email" required :error="__('design-system.validation_required')" />
                        <x-ui.field-error for="example-email">{{ __('design-system.validation_required') }}</x-ui.field-error>
                    </div>
                    <div class="grid content-start gap-2">
                        <x-ui.label for="example-category">{{ __('design-system.select_label') }}</x-ui.label>
                        <x-ui.select id="example-category" name="category">
                            <option value="">{{ __('design-system.select_placeholder') }}</option>
                            <option value="one">{{ __('design-system.option_one') }}</option>
                            <option value="two">{{ __('design-system.option_two') }}</option>
                        </x-ui.select>
                    </div>
                    <div class="grid content-start gap-2 sm:col-span-2">
                        <x-ui.label for="example-notes">{{ __('design-system.textarea_label') }}</x-ui.label>
                        <x-ui.textarea id="example-notes" name="notes" placeholder="{{ __('design-system.textarea_placeholder') }}"></x-ui.textarea>
                    </div>

                    <fieldset class="grid content-start gap-3">
                        <legend class="ui-label">{{ __('design-system.checkbox_group') }}</legend>
                        <label class="flex min-h-6 items-center gap-2.5 text-sm">
                            <x-ui.checkbox name="updates" value="yes" checked />
                            <span>{{ __('design-system.checkbox_label') }}</span>
                        </label>
                        <label class="flex min-h-6 items-center gap-2.5 text-sm text-muted-foreground">
                            <x-ui.checkbox name="disabled-option" disabled />
                            <span>{{ __('design-system.disabled') }}</span>
                        </label>
                    </fieldset>

                    <fieldset class="grid content-start gap-3">
                        <legend class="ui-label">{{ __('design-system.radio_group') }}</legend>
                        <label class="flex min-h-6 items-center gap-2.5 text-sm">
                            <x-ui.radio name="visibility" value="private" checked />
                            <span>{{ __('design-system.radio_private') }}</span>
                        </label>
                        <label class="flex min-h-6 items-center gap-2.5 text-sm">
                            <x-ui.radio name="visibility" value="public" />
                            <span>{{ __('design-system.radio_public') }}</span>
                        </label>
                    </fieldset>

                    <div class="flex flex-wrap items-center gap-4 sm:col-span-2">
                        <label class="inline-flex min-h-11 items-center gap-3 text-sm">
                            <x-ui.switch id="example-switch" name="notifications" checked />
                            <span>{{ __('design-system.switch_label') }}</span>
                        </label>
                        <label class="inline-flex min-h-11 items-center gap-3 text-sm text-muted-foreground">
                            <x-ui.switch id="disabled-switch" disabled />
                            <span>{{ __('design-system.disabled') }}</span>
                        </label>
                    </div>
                </div>
            </section>

            <section aria-labelledby="feedback-heading" class="grid gap-5">
                <div>
                    <x-ui.heading id="feedback-heading" level="2">{{ __('design-system.feedback') }}</x-ui.heading>
                    <x-ui.text tone="muted" class="mt-1">{{ __('design-system.feedback_description') }}</x-ui.text>
                </div>
                <div class="grid gap-5 rounded-panel border border-border bg-surface p-5 sm:p-6 lg:grid-cols-2">
                    <div class="grid content-start gap-4">
                        <div class="flex flex-wrap gap-2">
                            <x-ui.badge>{{ __('design-system.badge_default') }}</x-ui.badge>
                            <x-ui.badge variant="success">{{ __('design-system.badge_success') }}</x-ui.badge>
                            <x-ui.badge variant="warning">{{ __('design-system.badge_warning') }}</x-ui.badge>
                            <x-ui.badge variant="danger">{{ __('design-system.badge_danger') }}</x-ui.badge>
                            <x-ui.badge variant="info">{{ __('design-system.badge_info') }}</x-ui.badge>
                        </div>
                        <div class="flex items-center gap-3">
                            <x-ui.avatar name="Ayu Pratama" size="lg">AP</x-ui.avatar>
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
            </section>

            <section aria-labelledby="locale-heading" class="grid gap-5">
                <div>
                    <x-ui.heading id="locale-heading" level="2">{{ __('design-system.locale_examples') }}</x-ui.heading>
                    <x-ui.text tone="muted" class="mt-1">{{ __('design-system.locale_description') }}</x-ui.text>
                </div>
                <div class="grid gap-4 rounded-panel border border-border bg-surface p-5 sm:grid-cols-2 sm:p-6">
                    <div lang="en" class="grid content-start gap-2">
                        <x-ui.badge variant="outline">English</x-ui.badge>
                        <x-ui.label>{{ __('design-system.long_label', [], 'en') }}</x-ui.label>
                        <x-ui.text size="sm" tone="muted">{{ __('design-system.long_translation', [], 'en') }}</x-ui.text>
                    </div>
                    <div lang="id" class="grid content-start gap-2">
                        <x-ui.badge variant="outline">Bahasa Indonesia</x-ui.badge>
                        <x-ui.label>{{ __('design-system.long_label', [], 'id') }}</x-ui.label>
                        <x-ui.text size="sm" tone="muted">{{ __('design-system.long_translation', [], 'id') }}</x-ui.text>
                    </div>
                </div>
            </section>

            <footer class="border-t border-border pt-5">
                <x-ui.text size="sm" tone="muted">{{ __('design-system.showcase_footer') }}</x-ui.text>
            </footer>
        </main>
    </div>
</body>
</html>
