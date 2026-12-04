@props(['href', 'direction' => 'none'])
@php
    $direction = in_array($direction, ['none', 'ascending', 'descending'], true) ? $direction : 'none';
    $icon = match ($direction) {
        'ascending' => 'sort-up',
        'descending' => 'sort-down',
        default => 'sort-both',
    };
@endphp
<th scope="col" @if ($direction !== 'none') aria-sort="{{ $direction }}" @endif {{ $attributes->class(['ds-sort-header']) }}>
    <a class="ds-sort-control" href="{{ $href }}">
        {{ $slot }}
        <x-ui.icon :name="$icon" size="sm" />
    </a>
</th>
