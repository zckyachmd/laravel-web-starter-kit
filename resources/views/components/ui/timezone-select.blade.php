@props(['id', 'name', 'options' => [], 'value' => null])

<div class="grid gap-field">
    <x-ui.label :for="$id">{{ __('date-picker.timezone') }}</x-ui.label>
    <x-ui.select :id="$id" :name="$name" searchable {{ $attributes }}>
        <option value="">{{ __('date-picker.choose_timezone') }}</option>
        @foreach ($options as $timezone)
            <option value="{{ $timezone }}" @selected($value === $timezone)>{{ str_replace('_', ' ', $timezone) }}</option>
        @endforeach
    </x-ui.select>
</div>
