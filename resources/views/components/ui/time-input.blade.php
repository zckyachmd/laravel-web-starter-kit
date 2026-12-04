@props([
    'id' => null,
    'step' => null,
    'inline' => false,
    'nativeOnly' => false,
    'seconds' => false,
    'timezoneName' => null,
    'timezoneOptions' => [],
    'timezoneValue' => null,
])

@php($id ??= 'time-'.\Illuminate\Support\Str::uuid())

<div class="ui-time-input" data-ui-time-input @if ($nativeOnly) data-ui-time-native-only @endif @if ($inline) data-ui-time-inline @endif @if ($seconds) data-ui-time-seconds @endif>
    <x-ui.input type="time" :id="$id" :step="$step ?? ($seconds ? 1 : null)" data-ui-time-native {{ $attributes->except('type') }} />
    @unless ($inline)
        <button type="button" id="{{ $id }}-time-trigger" class="ui-input ui-input--md ui-date-picker__launch ui-time-input__trigger" data-empty-label="{{ __('date-picker.open_time') }}" aria-haspopup="dialog" aria-controls="{{ $id }}-time-panel" data-ui-time-trigger hidden>
            <span id="{{ $id }}-time-value" data-ui-time-value></span>
            <x-ui.icon name="clock" size="sm" />
        </button>
    @endunless
    <div id="{{ $id }}-time-panel" class="ui-time-input__panel" tabindex="-1" role="{{ $inline ? 'group' : 'dialog' }}" aria-label="{{ __('date-picker.time') }}" data-ui-time-panel data-empty-part="{{ __('date-picker.choose_time_part') }}" hidden>
        <div class="ui-time-input__parts">
            <div data-ui-time-hour-field>
                <x-ui.label :for="$id.'-hour'">{{ __('date-picker.hour') }}</x-ui.label>
                <x-ui.select :id="$id.'-hour'" size="sm" searchable data-ui-select-managed data-ui-time-hour form="" />
            </div>
            <div data-ui-time-minute-field>
                <x-ui.label :for="$id.'-minute'">{{ __('date-picker.minute') }}</x-ui.label>
                <x-ui.select :id="$id.'-minute'" size="sm" searchable data-ui-select-managed data-ui-time-minute form="" />
            </div>
            <div data-ui-time-second-field hidden>
                <x-ui.label :for="$id.'-second'">{{ __('date-picker.second') }}</x-ui.label>
                <x-ui.select :id="$id.'-second'" size="sm" searchable data-ui-select-managed data-ui-time-second form="" />
            </div>
            <div data-ui-time-period-field hidden>
                <x-ui.label :for="$id.'-period'">{{ __('date-picker.period') }}</x-ui.label>
                <x-ui.select :id="$id.'-period'" size="sm" searchable data-ui-select-managed data-ui-time-period form="" />
            </div>
        </div>
        <p data-ui-time-error data-invalid-message="{{ __('date-picker.invalid_time') }}" role="status" hidden></p>
        @unless ($inline)
            <div class="ui-time-input__actions ui-picker-actions">
                <div class="ui-picker-actions__secondary">
                    <x-ui.button type="button" size="sm" variant="ghost" data-ui-time-now>{{ __('date-picker.now') }}</x-ui.button>
                    <x-ui.button type="button" size="sm" variant="ghost" data-ui-time-clear hidden>{{ __('date-picker.clear') }}</x-ui.button>
                </div>
                <div class="ui-picker-actions__commit">
                    <x-ui.button type="button" size="sm" variant="outline" data-ui-time-cancel>{{ __('date-picker.cancel') }}</x-ui.button>
                    <x-ui.button type="button" size="sm" data-ui-time-apply>{{ __('date-picker.apply') }}</x-ui.button>
                </div>
            </div>
        @endunless
    </div>
    <p id="{{ $id }}-time-invalid" class="ui-date-picker__error" data-ui-time-invalid role="alert" hidden></p>
</div>
@if ($timezoneName)
    <x-ui.timezone-select :id="$id.'-timezone'" :name="$timezoneName" :options="$timezoneOptions" :value="$timezoneValue" {{ $attributes->only(['form', 'disabled']) }} />
@endif
