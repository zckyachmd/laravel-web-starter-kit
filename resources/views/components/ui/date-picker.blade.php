@props([
    'id',
    'name',
    'label',
    'mode' => 'date',
    'variant' => 'single',
    'size' => 'md',
    'value' => null,
    'endName' => null,
    'endValue' => null,
    'startLabel' => null,
    'endLabel' => null,
    'min' => null,
    'max' => null,
    'step' => null,
    'seconds' => false,
    'form' => null,
    'error' => null,
    'endError' => null,
    'required' => false,
    'disabled' => false,
])

@php
    $mode = in_array($mode, ['date', 'datetime-local'], true) ? $mode : 'date';
    $variant = in_array($variant, ['single', 'range'], true) ? $variant : 'single';
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $range = $variant === 'range';
    $step ??= $seconds && $mode === 'datetime-local' ? 1 : null;
    if ($range && (! is_string($endName) || $endName === '' || $endName === $name)) {
        throw new \InvalidArgumentException('A date range needs two distinct field names.');
    }

    $fields = [[
        'id' => $id,
        'name' => $name,
        'label' => $range ? ($startLabel ?? __($mode === 'date' ? 'date-picker.start_date' : 'date-picker.start_datetime')) : $label,
        'value' => $value,
        'error' => $error,
    ]];
    if ($range) {
        $fields[] = [
            'id' => $id.'-end',
            'name' => $endName,
            'label' => $endLabel ?? __($mode === 'date' ? 'date-picker.end_date' : 'date-picker.end_datetime'),
            'value' => $endValue,
            'error' => $endError,
        ];
    }
@endphp

@if ($range)
    <fieldset data-ui-date-picker {{ $attributes->class(['ui-date-picker', 'ui-date-picker--range']) }}>
        <legend class="sr-only">{{ $label }}</legend>
@else
    <div data-ui-date-picker {{ $attributes->class(['ui-date-picker', 'ui-date-picker--single']) }}>
@endif
    @foreach ($fields as $field)
        <div class="ui-date-picker__field">
            <x-ui.label :for="$field['id']" :id="$field['id'].'-picker-label'" :required="$required">{{ $field['label'] }}</x-ui.label>
            <div class="ui-date-picker__control">
                <x-ui.input
                    :type="$mode"
                    :size="$size"
                    :id="$field['id']"
                    :name="$field['name']"
                    :value="$field['value']"
                    :min="$min"
                    :max="$max"
                    :step="$step"
                    :form="$form"
                    :error="$field['error']"
                    :required="$required"
                    :disabled="$disabled"
                    data-ui-date-native
                />
                @unless ($disabled)
                    <button
                        type="button"
                        id="{{ $field['id'] }}-picker-trigger"
                        class="ui-input ui-input--{{ $size }} ui-date-picker__launch"
                        aria-haspopup="dialog"
                        aria-expanded="false"
                        aria-controls="{{ $field['id'] }}-picker-dialog"
                        popovertarget="{{ $field['id'] }}-picker-dialog"
                        aria-labelledby="{{ $field['id'] }}-picker-label {{ $field['id'] }}-picker-value"
                        data-empty-label="{{ __($mode === 'date' ? 'date-picker.pick_value' : 'date-picker.pick_datetime') }}"
                        data-ui-date-launch
                        hidden
                    >
                        <span id="{{ $field['id'] }}-picker-value" @class(['ui-date-picker__value', 'ui-date-picker__value--datetime' => $mode === 'datetime-local']) data-ui-date-value>
                            <span data-ui-date-date-text></span><span data-ui-date-time-text hidden></span>
                        </span>
                        <x-ui.icon name="calendar" size="sm" />
                    </button>
                    <div
                        id="{{ $field['id'] }}-picker-dialog"
                        class="ui-date-picker__dialog"
                        role="dialog"
                        aria-labelledby="{{ $field['id'] }}-picker-title"
                        popover="auto"
                        data-ui-date-dialog
                        hidden
                    >
                        <h2 id="{{ $field['id'] }}-picker-title" class="sr-only">{{ __('date-picker.open_calendar', ['field' => $field['label']]) }}</h2>
                        <div class="ui-date-picker__scroll" data-ui-date-scroll>
                            <div class="ui-date-picker__month-nav">
                                <x-ui.button variant="ghost" size="sm" icon="chevron-right" :label="__('date-picker.previous_month')" class="ui-date-picker__month-button" data-ui-date-prev />
                                <div class="ui-date-picker__period">
                                    <div class="ui-date-picker__period-field">
                                        <x-ui.select size="sm" :aria-label="__('date-picker.month')" data-ui-select-managed data-ui-date-month-select form="" />
                                    </div>
                                    <div class="ui-date-picker__period-field">
                                        <x-ui.select size="sm" :aria-label="__('date-picker.year')" data-ui-select-managed data-ui-date-year form="" />
                                    </div>
                                </div>
                                <p id="{{ $field['id'] }}-picker-month" class="sr-only" aria-live="polite" data-ui-date-month></p>
                                <x-ui.button variant="ghost" size="sm" icon="chevron-right" :label="__('date-picker.next_month')" class="ui-date-picker__month-button" data-ui-date-next />
                            </div>
                            <table class="ui-date-picker__calendar" role="grid" aria-labelledby="{{ $field['id'] }}-picker-month">
                                <thead><tr data-ui-date-week></tr></thead>
                                <tbody data-ui-date-days></tbody>
                            </table>
                            @if ($mode === 'datetime-local')
                                <div class="ui-date-picker__time">
                                    <x-ui.label :for="$field['id'].'-picker-time'">{{ __('date-picker.time') }}</x-ui.label>
                                    @php
                                        $hasSeconds = $seconds || $step === 'any' || ($step !== null && fmod((float) $step, 60) !== 0.0)
                                            || max(strlen((string) $field['value']), strlen((string) $min), strlen((string) $max)) > 16;
                                        $hasFractionalSeconds = ($step !== null && $step !== 'any' && fmod((float) $step, 1) !== 0.0)
                                            || str_contains((string) $field['value'].$min.$max, '.');
                                    @endphp
                                    <x-ui.time-picker form="" :id="$field['id'].'-picker-time'" :step="$hasFractionalSeconds ? ($step ?? 'any') : ($hasSeconds ? 1 : 60)" :seconds="$hasSeconds" :native-only="$hasFractionalSeconds" inline data-ui-date-time />
                                </div>
                            @endif
                            <p class="ui-date-picker__error" role="status" data-choose-day="{{ __('date-picker.choose_day') }}" data-choose-time="{{ __('date-picker.choose_time') }}" data-ui-date-feedback></p>
                        </div>
                        <div class="ui-date-picker__dialog-actions ui-picker-actions" data-ui-date-actions>
                            <div class="ui-picker-actions__secondary">
                                <x-ui.button type="button" variant="ghost" size="sm" data-ui-date-today>{{ __($mode === 'date' ? 'date-picker.today' : 'date-picker.now') }}</x-ui.button>
                                @unless ($required)
                                    <x-ui.button type="button" variant="ghost" size="sm" data-ui-date-clear hidden>{{ __('date-picker.clear') }}</x-ui.button>
                                @endunless
                            </div>
                            <div class="ui-picker-actions__commit">
                                <x-ui.button type="button" variant="outline" size="sm" data-ui-date-cancel>{{ __('date-picker.cancel') }}</x-ui.button>
                                <x-ui.button type="button" size="sm" data-ui-date-apply>{{ __('date-picker.apply') }}</x-ui.button>
                            </div>
                        </div>
                    </div>
                    <p id="{{ $field['id'] }}-picker-invalid" class="ui-date-picker__error" role="alert" data-ui-date-invalid hidden></p>
                @endunless
            </div>
            @if ($field['error'])
                <x-ui.field-error :for="$field['id']">{{ $field['error'] }}</x-ui.field-error>
            @endif
        </div>
    @endforeach
@if ($range)
    </fieldset>
@else
    </div>
@endif
