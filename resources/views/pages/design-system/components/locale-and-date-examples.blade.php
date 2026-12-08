<section aria-labelledby="locale-heading" class="grid gap-4">
    <div class="grid gap-field">
        <x-ui.heading id="locale-heading" level="2" size="title">{{ __('design-system.locale.locale_examples') }}</x-ui.heading>
        <x-ui.text tone="muted">{{ __('design-system.locale.locale_description') }}</x-ui.text>
    </div>
    <div class="grid gap-5 sm:grid-cols-2 sm:gap-7">
        <div lang="en" class="grid content-start gap-2">
            <x-ui.badge variant="outline" class="w-fit">English</x-ui.badge>
            <x-ui.label>{{ __('design-system.locale.long_label', [], 'en') }}</x-ui.label>
            <x-ui.text size="sm" tone="muted">{{ __('design-system.locale.long_translation', [], 'en') }}</x-ui.text>
        </div>
        <div lang="id" class="grid content-start gap-2">
            <x-ui.badge variant="outline" class="w-fit">Bahasa Indonesia</x-ui.badge>
            <x-ui.label>{{ __('design-system.locale.long_label', [], 'id') }}</x-ui.label>
            <x-ui.text size="sm" tone="muted">{{ __('design-system.locale.long_translation', [], 'id') }}</x-ui.text>
        </div>
    </div>
</section>

<div class="grid items-start gap-group lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
    <section aria-labelledby="searchable-select-heading" class="grid gap-field">
        <x-ui.heading id="searchable-select-heading" level="2" size="section">{{ __('design-system.catalog.select_demo_heading') }}</x-ui.heading>
        <form method="get" action="{{ route('dev.design-system') }}" class="grid max-w-sm gap-field">
            <x-ui.label for="example-searchable-team">{{ __('design-system.catalog.select_demo_label') }}</x-ui.label>
            <x-ui.select id="example-searchable-team" name="team" searchable>
                <option value="">{{ __('design-system.catalog.select_demo_all') }}</option>
                <optgroup label="{{ __('design-system.catalog.select_demo_operations') }}">
                    <option value="design" @selected(request()->query('team') === 'design')>Design Ops</option>
                    <option value="cafe" @selected(request()->query('team') === 'cafe')>Café Ops</option>
                    <option value="field" @selected(request()->query('team') === 'field')>Field Research</option>
                </optgroup>
                <optgroup label="{{ __('design-system.catalog.select_demo_archive') }}">
                    <option value="archived" disabled>Archived Workspaces</option>
                </optgroup>
            </x-ui.select>
            <x-ui.button type="submit" variant="secondary">{{ __('design-system.catalog.select_demo_submit') }}</x-ui.button>
        </form>
    </section>

    <section aria-labelledby="date-input-heading" class="grid min-w-0 gap-field">
        <x-ui.heading id="date-input-heading" level="2" size="section">{{ __('ui.date.demo_heading') }}</x-ui.heading>
        <x-ui.text size="sm" tone="muted">{{ __('design-system.catalog.date_explain') }}</x-ui.text>
        <form method="get" action="{{ route('dev.design-system') }}#date-input-heading" class="grid min-w-0 gap-group">
            <input type="hidden" name="date_specimen" value="1">
            @foreach ($query as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <div class="grid min-w-0 items-start gap-group sm:grid-cols-2">
                <x-ui.date-picker id="example-date" name="example_date" :label="__('ui.date.demo_date')" :value="$dateValues['example_date']" min="2026-01-01" max="2027-12-31" />
                <div class="grid min-w-0 gap-field sm:col-span-2 sm:row-start-2">
                    <x-ui.date-picker mode="datetime-local" seconds id="example-date-time" name="example_date_time" :label="__('ui.date.demo_date_time')" :value="$dateValues['example_date_time']" />
                    <div class="grid gap-field">
                        <x-ui.label for="example-date-time-timezone">{{ __('ui.date.timezone') }}</x-ui.label>
                        <x-ui.select id="example-date-time-timezone" name="example_date_time_zone" searchable>
                            <option value="">{{ __('ui.date.choose_timezone') }}</option>
                            @foreach ($timezones as $timezone)
                                <option value="{{ $timezone }}" @selected($dateValues['example_date_time_zone'] === $timezone)>{{ str_replace('_', ' ', $timezone) }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </div>
                <div class="grid min-w-0 content-start gap-field">
                    <x-ui.label for="example-time">{{ __('ui.date.time') }}</x-ui.label>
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
