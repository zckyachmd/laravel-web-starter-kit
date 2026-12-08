<section aria-labelledby="workspace-heading" class="grid gap-group">
    <div class="grid gap-1">
        <x-ui.heading id="workspace-heading" level="2" size="title">{{ __('design-system.specimen.specimen_title') }}</x-ui.heading>
        <x-ui.text tone="muted" class="max-w-reading">{{ __('design-system.specimen.specimen_subtitle') }}</x-ui.text>
    </div>

    <div data-preview-panel class="rounded-panel border border-border bg-surface">
        <div class="grid gap-group p-panel sm:grid-cols-[minmax(0,0.75fr)_minmax(0,1fr)]">
            <div class="grid content-start gap-1">
                <x-ui.heading level="2" size="subsection">{{ __('design-system.specimen.workspace_section') }}</x-ui.heading>
                <x-ui.text size="sm" tone="muted">{{ __('design-system.specimen.workspace_description') }}</x-ui.text>
            </div>
            <form id="example-category-form" action="{{ route('dev.design-system') }}" method="get" class="grid content-start gap-field" data-native-form-example>
                <x-ui.label for="example-category" required>{{ __('design-system.forms.select_label') }}</x-ui.label>
                <x-ui.select id="example-category" name="category" aria-describedby="example-category-help" required>
                    <option value="">{{ __('design-system.forms.select_placeholder') }}</option>
                    <option value="one" @selected(($selectedCategory ?? null) === 'one')>{{ __('design-system.forms.option_one') }}</option>
                    <option value="two" @selected(($selectedCategory ?? null) === 'two')>{{ __('design-system.forms.option_two') }}</option>
                    <option value="unavailable" disabled>{{ __('design-system.buttons.disabled') }}</option>
                </x-ui.select>
                <x-ui.text id="example-category-help" size="sm" tone="muted">{{ __('design-system.specimen.select_help') }}</x-ui.text>
            </form>
            @if (($selectedCategory ?? null) !== null)
                <x-ui.alert variant="success" id="example-category-result" class="sm:col-span-2">
                    {{ __('design-system.specimen.preview_result', ['workspace' => __('design-system.forms.option_'.($selectedCategory === 'one' ? 'one' : 'two'))]) }}
                </x-ui.alert>
            @endif
        </div>

        <div class="flex flex-col gap-action rounded-b-panel border-t border-border px-panel py-3 sm:flex-row sm:items-center sm:justify-between">
            <x-ui.text size="xs" tone="muted">{{ __('design-system.specimen.specimen_submission_note') }}</x-ui.text>
            <div class="flex flex-wrap items-center justify-end gap-action sm:shrink-0">
                <x-ui.button form="example-category-form" type="reset" variant="ghost">{{ __('design-system.specimen.reset_selection') }}</x-ui.button>
                <x-ui.button form="example-category-form" type="submit">{{ __('design-system.forms.submit_selection') }}</x-ui.button>
            </div>
        </div>
    </div>
</section>
