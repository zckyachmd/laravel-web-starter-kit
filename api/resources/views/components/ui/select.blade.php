@props(['size' => 'md', 'error' => null, 'searchable' => false, 'native' => false])

@php
    if ($attributes->has('multiple')) {
        throw new \InvalidArgumentException('The x-ui.select component supports single selection only.');
    }

    if ($native && $searchable) {
        throw new InvalidArgumentException('A searchable Select requires its enhanced popup.');
    }

    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $id = $attributes->get('id');
    $describedBy = trim(implode(' ', array_filter([
        $attributes->get('aria-describedby'),
        $error && $id ? $id.'-error' : null,
    ])));
    $invalid = $error ? 'true' : $attributes->get('aria-invalid');
@endphp

<div data-ui-select data-ui-select-size="{{ $size }}" @if ($searchable) data-ui-select-searchable @endif @if ($native) data-ui-select-native-only @endif {{ $attributes->only('class')->class(['ui-select-field']) }}>
    <select
        data-ui-select-native
        {{ $attributes->except(['class', 'aria-invalid', 'aria-describedby'])->class(['ui-select', 'ui-select--'.$size])->merge([
            'aria-invalid' => $invalid,
            'aria-describedby' => $describedBy ?: null,
        ]) }}
    >{{ $slot }}</select>
    <x-ui.icon name="chevron-down" class="ui-select__native-chevron" size="sm" />

    @unless ($native)
        @if ($searchable)
            <div class="ui-select__search-wrap">
                <input
                    type="text"
                    class="ui-select__trigger ui-select__search ui-select--{{ $size }}"
                    data-ui-select-trigger
                    role="combobox"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-autocomplete="list"
                    autocomplete="off"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="{{ __('ui.select.search_placeholder') }}"
                    hidden
                >
                <x-ui.icon name="search" class="ui-select__search-mark" size="sm" />
                <x-ui.icon name="chevron-down" class="ui-select__search-chevron" size="sm" />
            </div>
        @else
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
                <x-ui.icon name="chevron-down" class="ui-select__chevron" size="sm" />
            </button>
        @endif

        <div class="ui-select__popup" data-ui-select-popup hidden>
            <div class="ui-select__listbox" data-ui-select-listbox role="listbox"></div>
            @if ($searchable)
                <p class="ui-select__empty" data-ui-select-empty data-message="{{ __('ui.select.no_matches') }}" role="status"></p>
            @endif
        </div>
    @endunless
</div>
