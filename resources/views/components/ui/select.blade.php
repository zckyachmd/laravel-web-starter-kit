@props(['size' => 'md', 'error' => null])

@php
    if ($attributes->has('multiple')) {
        throw new \InvalidArgumentException('The x-ui.select component supports single selection only.');
    }

    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $id = $attributes->get('id');
    $describedBy = trim(implode(' ', array_filter([
        $attributes->get('aria-describedby'),
        $error && $id ? $id.'-error' : null,
    ])));
    $invalid = $error ? 'true' : $attributes->get('aria-invalid');
@endphp

<div data-ui-select data-ui-select-size="{{ $size }}" {{ $attributes->only('class')->class(['ui-select-field']) }}>
    <select
        data-ui-select-native
        {{ $attributes->except(['class', 'aria-invalid', 'aria-describedby'])->class(['ui-select', 'ui-select--'.$size])->merge([
            'aria-invalid' => $invalid,
            'aria-describedby' => $describedBy ?: null,
        ]) }}
    >{{ $slot }}</select>

    <button
        type="button"
        class="ui-select__trigger ui-select--{{ $size }}"
        data-ui-select-trigger
        role="combobox"
        aria-haspopup="listbox"
        aria-expanded="false"
        hidden
    >
        <span data-ui-select-value></span>
        <svg class="ui-select__chevron" viewBox="0 0 20 20" aria-hidden="true" focusable="false">
            <path d="m5.5 7.5 4.5 4.5 4.5-4.5" />
        </svg>
    </button>

    <div class="ui-select__popup" data-ui-select-popup hidden>
        <div class="ui-select__listbox" data-ui-select-listbox role="listbox"></div>
    </div>
</div>
