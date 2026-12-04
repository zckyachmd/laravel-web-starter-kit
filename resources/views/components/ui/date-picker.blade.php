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
                        aria-controls="{{ $field['id'] }}-picker-dialog"
                        aria-labelledby="{{ $field['id'] }}-picker-label {{ $field['id'] }}-picker-value"
                        data-empty-label="{{ __($mode === 'date' ? 'date-picker.pick_value' : 'date-picker.pick_datetime') }}"
                        data-ui-date-launch
                        hidden
                    >
                        <x-ui.icon name="calendar" size="sm" />
                        <span id="{{ $field['id'] }}-picker-value" data-ui-date-value></span>
                    </button>
                    <dialog
                        id="{{ $field['id'] }}-picker-dialog"
                        class="ui-date-picker__dialog"
                        aria-labelledby="{{ $field['id'] }}-picker-title"
                        data-ui-date-dialog
                    >
                        <h2 id="{{ $field['id'] }}-picker-title" class="sr-only">{{ __('date-picker.open_calendar', ['field' => $field['label']]) }}</h2>
                        <div class="ui-date-picker__month-nav">
                            <x-ui.icon-button size="sm" :label="__('date-picker.previous_month')" class="ui-date-picker__month-button" data-ui-date-prev><x-ui.icon name="chevron-right" size="sm" /></x-ui.icon-button>
                            <p id="{{ $field['id'] }}-picker-month" class="ui-date-picker__month" aria-live="polite" data-ui-date-month></p>
                            <x-ui.icon-button size="sm" :label="__('date-picker.next_month')" class="ui-date-picker__month-button" data-ui-date-next><x-ui.icon name="chevron-right" size="sm" /></x-ui.icon-button>
                        </div>
                        <table class="ui-date-picker__calendar" role="grid" aria-labelledby="{{ $field['id'] }}-picker-month">
                            <thead><tr data-ui-date-week></tr></thead>
                            <tbody data-ui-date-days></tbody>
                        </table>
                        @if ($mode === 'datetime-local')
                            <div class="ui-date-picker__time">
                                <x-ui.label :for="$field['id'].'-picker-time'">{{ __('date-picker.time') }}</x-ui.label>
                                <x-ui.input type="time" size="sm" form="" :id="$field['id'].'-picker-time'" :step="$step ?? 60" data-ui-date-time />
                            </div>
                        @endif
                        <p class="ui-date-picker__error" role="status" data-choose-day="{{ __('date-picker.choose_day') }}" data-choose-time="{{ __('date-picker.choose_time') }}" data-ui-date-feedback></p>
                        <div class="ui-date-picker__dialog-actions">
                            <x-ui.button type="button" variant="ghost" size="sm" data-ui-date-today>{{ __('date-picker.today') }}</x-ui.button>
                            @unless ($required)
                                <x-ui.button type="button" variant="ghost" size="sm" data-ui-date-clear>{{ __('date-picker.clear') }}</x-ui.button>
                            @endunless
                            <x-ui.button type="button" variant="ghost" size="sm" data-ui-date-cancel>{{ __('date-picker.cancel') }}</x-ui.button>
                            <x-ui.button type="button" size="sm" data-ui-date-apply>{{ __('date-picker.apply') }}</x-ui.button>
                        </div>
                    </dialog>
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
