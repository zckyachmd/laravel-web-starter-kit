@props(['href' => null, 'direction' => 'none', 'filtered' => false])
@php
    $direction = in_array($direction, ['none', 'ascending', 'descending'], true) ? $direction : 'none';
    $icon = match ($direction) {
        'ascending' => 'sort-up',
        'descending' => 'sort-down',
        default => 'sort-both',
    };
@endphp
<th scope="col" @if ($direction !== 'none') aria-sort="{{ $direction }}" @endif {{ $attributes->class(['ds-sort-header']) }}>
    @isset($filter)
        <details class="ds-column-filter">
            <summary class="ds-sort-control" @if ($filtered) data-column-filter-active @endif>
                {{ $slot }}
                <x-ui.icon :name="$direction !== 'none' ? $icon : ($filtered || ! $href ? 'filter' : 'chevron-down')" size="sm" />
                @if ($filtered)<span class="sr-only">{{ __('ui.table.filter_active') }}</span>@endif
            </summary>
            {{ $filter }}
        </details>
    @elseif ($href)
        <a class="ds-sort-control" href="{{ $href }}">
            {{ $slot }}
            <x-ui.icon :name="$icon" size="sm" />
        </a>
    @else
        {{ $slot }}
    @endisset
</th>
