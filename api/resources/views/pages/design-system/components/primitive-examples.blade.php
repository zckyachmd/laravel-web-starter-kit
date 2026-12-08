<section aria-labelledby="primitives-heading" class="grid gap-4">
    <div class="grid gap-field">
        <x-ui.heading id="primitives-heading" level="2" size="title">{{ __('design-system.page.primitives_section') }}</x-ui.heading>
        <x-ui.text tone="muted">{{ __('design-system.page.primitives_description') }}</x-ui.text>
    </div>

    <div class="divide-y divide-border border-y border-border">
        <div data-primitive-field-states>
            <div class="grid gap-1 pt-5">
                <x-ui.heading level="3" size="subsection">{{ __('design-system.forms.reference_fields') }}</x-ui.heading>
            </div>
            <div class="grid gap-4 py-5 sm:gap-x-6 sm:grid-cols-2">
                <div class="grid content-start gap-field">
                    <div class="ds-search-label">
                        <x-ui.tooltip :label="__('design-system.tooltips.tooltip_help')" :text="__('design-system.tooltips.tooltip_copy')" popup-id="tooltip-example">
                            <x-ui.icon name="info" size="sm" />
                        </x-ui.tooltip>
                        <x-ui.label for="example-name" required>{{ __('design-system.forms.name_label') }}</x-ui.label>
                    </div>
                    <x-ui.input id="example-name" autocomplete="name" aria-describedby="example-name-help" required placeholder="{{ __('design-system.forms.name_placeholder') }}" />
                    <x-ui.text id="example-name-help" size="xs" tone="muted" class="mt-0.5">{{ __('design-system.forms.name_help') }}</x-ui.text>
                </div>
                <div class="grid content-start gap-field">
                    <x-ui.label for="example-email" required>{{ __('design-system.forms.email_label') }}</x-ui.label>
                    <x-ui.input id="example-email" type="email" value="not-an-email" readonly required :error="__('design-system.forms.validation_required')" />
                    <x-ui.field-error for="example-email">{{ __('design-system.forms.validation_required') }}</x-ui.field-error>
                    <x-ui.text size="xs" tone="muted">{{ __('design-system.catalog.static_error') }}</x-ui.text>
                </div>
                <div class="grid content-start gap-field">
                    <x-ui.label for="example-file">{{ __('design-system.forms.file_label') }}</x-ui.label>
                    <x-ui.input type="file" id="example-file" accept=".pdf,.png" aria-describedby="example-file-help" />
                    <x-ui.text id="example-file-help" size="xs" tone="muted">{{ __('design-system.forms.file_help') }}</x-ui.text>
                </div>
                <div class="grid content-start gap-field">
                    <x-ui.label for="example-password">{{ __('design-system.forms.password_label') }}</x-ui.label>
                    <x-ui.input type="password" reveal id="example-password" autocomplete="new-password" aria-describedby="example-password-help" />
                    <x-ui.text id="example-password-help" size="xs" tone="muted">{{ __('design-system.forms.password_help') }}</x-ui.text>
                </div>
                <div class="grid content-start gap-field">
                    <x-ui.label for="example-notes">{{ __('design-system.forms.textarea_label') }}</x-ui.label>
                    <x-ui.textarea id="example-notes" placeholder="{{ __('design-system.forms.textarea_placeholder') }}" rows="3"></x-ui.textarea>
                </div>
                <div class="grid content-start gap-2">
                    <x-ui.heading level="3" size="label">{{ __('design-system.specimen.notification_section') }}</x-ui.heading>
                    <label for="example-switch" class="flex min-h-11 items-center justify-between gap-3 text-sm">
                        <span>{{ __('design-system.forms.switch_label') }}</span>
                        <x-ui.switch id="example-switch" aria-describedby="example-switch-help" checked />
                    </label>
                    <x-ui.text id="example-switch-help" size="xs" tone="muted">{{ __('design-system.specimen.notification_description') }}</x-ui.text>
                </div>
                <div class="grid content-start gap-field">
                    <x-ui.label for="disabled-category">{{ __('design-system.forms.disabled_select_label') }}</x-ui.label>
                    <x-ui.select id="disabled-category" disabled>
                        <option value="unavailable">{{ __('design-system.buttons.disabled') }}</option>
                    </x-ui.select>
                </div>
            </div>
        </div>
        <div class="grid gap-3 py-5 md:grid-cols-[minmax(10rem,0.55fr)_minmax(0,1fr)] md:items-start">
            <div class="grid gap-1">
                <x-ui.heading id="button-variants-heading" level="3" size="subsection">{{ __('design-system.buttons.button_variants') }}</x-ui.heading>
                <x-ui.text size="sm" tone="muted">{{ __('design-system.buttons.button_anatomy_note') }}</x-ui.text>
            </div>
            <div class="grid gap-3">
                <div class="flex flex-wrap items-center gap-field" role="group" aria-labelledby="button-variants-heading" data-button-variants>
                    <x-ui.button>{{ __('design-system.buttons.primary') }}</x-ui.button>
                    <x-ui.button variant="secondary">{{ __('design-system.buttons.secondary') }}</x-ui.button>
                    <x-ui.button variant="outline">{{ __('design-system.buttons.outline') }}</x-ui.button>
                    <x-ui.button variant="ghost">{{ __('design-system.buttons.ghost') }}</x-ui.button>
                    <x-ui.button variant="destructive">{{ __('design-system.buttons.destructive') }}</x-ui.button>
                    <x-ui.button variant="link">{{ __('design-system.buttons.link') }}</x-ui.button>
                </div>
                <div class="grid gap-field" id="button-icon-examples">
                    <x-ui.text size="sm" strong>{{ __('design-system.catalog.button_icon_examples') }}</x-ui.text>
                    <div class="flex flex-wrap items-center gap-action">
                        <x-ui.button leading-icon="plus">{{ __('design-system.catalog.button_icon_add_example') }}</x-ui.button>
                        <x-ui.button variant="outline" trailing-icon="chevron-right">{{ __('design-system.catalog.button_icon_detail_example') }}</x-ui.button>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button size="sm" variant="outline">{{ __('design-system.buttons.small') }}</x-ui.button>
                    <x-ui.button variant="outline">{{ __('design-system.buttons.default_size') }}</x-ui.button>
                    <x-ui.button size="lg" variant="outline">{{ __('design-system.buttons.large') }}</x-ui.button>
                    <x-ui.button icon="plus" :label="__('design-system.buttons.add_item_size', ['size' => strtolower(__('design-system.buttons.default_size'))])" variant="outline" />
                    <x-ui.button disabled>{{ __('design-system.buttons.disabled') }}</x-ui.button>
                    <x-ui.button loading>{{ __('design-system.buttons.pending_example') }}</x-ui.button>
                </div>
                <x-ui.text size="xs" tone="muted">{{ __('design-system.catalog.visual_buttons') }}</x-ui.text>
                <x-ui.text size="xs" tone="muted">{{ __('design-system.buttons.pending_note') }}</x-ui.text>
            </div>
        </div>

        <div class="grid gap-3 py-5 md:grid-cols-[minmax(10rem,0.55fr)_minmax(0,1fr)] md:items-start">
            <div class="grid gap-1">
                <x-ui.heading id="selection-examples" level="3" size="subsection">{{ __('design-system.forms.selection_states') }}</x-ui.heading>
                <x-ui.text size="sm" tone="muted">{{ __('design-system.forms.selection_states_description') }}</x-ui.text>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <fieldset class="grid content-start gap-2.5">
                    <legend class="ui-label">{{ __('design-system.forms.checkbox_group') }}</legend>
                    <label for="example-updates" class="flex min-h-11 items-center gap-2.5 text-sm">
                        <x-ui.checkbox id="example-updates" checked />
                        <span>{{ __('design-system.forms.checkbox_label') }}</span>
                    </label>
                    <label for="disabled-option" class="flex min-h-11 items-center gap-2.5 text-sm text-muted-foreground">
                        <x-ui.checkbox id="disabled-option" disabled />
                        <span>{{ __('design-system.buttons.disabled') }}</span>
                    </label>
                </fieldset>
                <fieldset class="grid content-start gap-2.5">
                    <legend class="ui-label">{{ __('design-system.forms.radio_group') }}</legend>
                    <label for="visibility-private" class="flex min-h-11 items-center gap-2.5 text-sm">
                        <x-ui.radio id="visibility-private" name="visibility" value="private" checked />
                        <span>{{ __('design-system.forms.radio_private') }}</span>
                    </label>
                    <label for="visibility-public" class="flex min-h-11 items-center gap-2.5 text-sm">
                        <x-ui.radio id="visibility-public" name="visibility" value="public" />
                        <span>{{ __('design-system.forms.radio_public') }}</span>
                    </label>
                </fieldset>
            </div>
        </div>

        <div class="grid gap-3 py-5 md:grid-cols-[minmax(10rem,0.55fr)_minmax(0,1fr)] md:items-start">
            <div class="grid gap-1">
                <x-ui.heading id="feedback-examples" level="3" size="subsection">{{ __('design-system.feedback.title') }}</x-ui.heading>
                <x-ui.text size="sm" tone="muted">{{ __('design-system.feedback.description') }}</x-ui.text>
            </div>
            <div class="grid gap-4 lg:grid-cols-2">
                <div class="grid content-start gap-3">
                    <div class="flex flex-wrap gap-2">
                        <x-ui.badge variant="outline">{{ __('design-system.buttons.outline') }}</x-ui.badge>
                        <x-ui.badge>{{ __('design-system.feedback.badge_default') }}</x-ui.badge>
                        <x-ui.badge variant="success">{{ __('design-system.feedback.badge_success') }}</x-ui.badge>
                        <x-ui.badge variant="warning">{{ __('design-system.feedback.badge_warning') }}</x-ui.badge>
                        <x-ui.badge variant="danger">{{ __('design-system.feedback.badge_danger') }}</x-ui.badge>
                        <x-ui.badge variant="info">{{ __('design-system.feedback.badge_info') }}</x-ui.badge>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.kbd :keys="['mod', 'K']" />
                        <x-ui.kbd :keys="['escape']" />
                        <x-ui.kbd :keys="['enter']" />
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <x-ui.avatar name="Ayu Pratama" size="md">AP</x-ui.avatar>
                        <x-ui.avatar :name="__('design-system.catalog.avatar_image')" src="{{ asset('images/design-system-avatar.svg') }}" size="md">AM</x-ui.avatar>
                        <x-ui.avatar :name="__('design-system.catalog.avatar_fallback')" src="data:image/png;base64,AA==" size="md">MN</x-ui.avatar>
                        <div class="grid gap-0.5">
                            <x-ui.text tone="strong">{{ __('design-system.feedback.avatar_name') }}</x-ui.text>
                            <x-ui.text size="sm" tone="muted">{{ __('design-system.feedback.avatar_description') }}</x-ui.text>
                        </div>
                    </div>
                </div>
                <div class="grid content-start gap-3">
                    <x-ui.alert variant="info"><x-ui.text size="sm">{{ __('design-system.feedback.alert_info') }}</x-ui.text></x-ui.alert>
                    <x-ui.alert variant="success"><x-ui.text size="sm">{{ __('design-system.feedback.alert_success') }}</x-ui.text></x-ui.alert>
                    <x-ui.alert variant="warning">{{ __('design-system.feedback.alert_warning') }}</x-ui.alert>
                    <x-ui.alert variant="danger">{{ __('design-system.feedback.alert_danger') }}</x-ui.alert>
                    <div class="flex items-center gap-3 py-1">
                        <x-ui.spinner label="{{ __('design-system.feedback.loading') }}" />
                        <x-ui.text size="sm" tone="muted">{{ __('design-system.feedback.loading') }}</x-ui.text>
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
