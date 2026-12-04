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
            <x-ui.label :for="$field['id']" :required="$required">{{ $field['label'] }}</x-ui.label>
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
                @if ($mode === 'date' && ! $disabled)
                    <button
                        type="button"
                        class="ui-date-picker__launch"
                        aria-label="{{ __('date-picker.open_calendar', ['field' => $field['label']]) }}"
                        data-ui-date-launch
                        hidden
                    >
                        <x-ui.icon name="calendar" size="sm" />
                    </button>
                @endif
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
