@props(['action', 'id', 'options', 'current'])
<form method="get" action="{{ $action }}" aria-label="{{ __('ui.table_page_size_form') }}" data-table-page-size {{ $attributes->class(['ds-page-size']) }}>
    {{ $slot }}
    <x-ui.label :for="$id">{{ __('ui.table_page_size') }}</x-ui.label>
    <x-ui.select :id="$id" name="per_page" size="sm" data-table-page-size-select>
        @foreach ($options as $option)
            <option value="{{ $option }}" @selected((string) $current === (string) $option)>{{ $option }}</option>
        @endforeach
    </x-ui.select>
    <x-ui.button type="submit" variant="secondary" size="sm" data-table-page-size-fallback>{{ __('ui.table_apply_page_size') }}</x-ui.button>
</form>
