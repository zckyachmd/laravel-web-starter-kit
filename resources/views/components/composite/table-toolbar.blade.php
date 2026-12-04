@props(['action', 'label'])
<form method="get" action="{{ $action }}" role="search" aria-label="{{ $label }}" {{ $attributes->class(['ds-table-toolbar']) }}>
    @isset($search)<div class="ds-table-toolbar__search">{{ $search }}</div>@endisset
    @isset($filters)<div class="ds-table-toolbar__filters">{{ $filters }}</div>@endisset
    @isset($advanced)<div class="ds-table-toolbar__advanced">{{ $advanced }}</div>@endisset
    @isset($actions)<div class="ds-table-toolbar__actions">{{ $actions }}</div>@endisset
    {{ $slot }}
</form>
