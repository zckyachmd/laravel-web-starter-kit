@props(['action', 'label', 'formId'])
<div {{ $attributes->class(['ds-table-toolbar']) }}>
    <form id="{{ $formId }}" class="ds-table-toolbar__controls" method="get" action="{{ $action }}" role="search" aria-label="{{ $label }}">
        @isset($search)<div class="ds-table-toolbar__search">{{ $search }}</div>@endisset
        @isset($filters)<div class="ds-table-toolbar__filters">{{ $filters }}</div>@endisset
        @isset($fields)<div class="ds-table-toolbar__fields">{{ $fields }}</div>@endisset
        {{ $slot }}
    </form>
    @if (isset($actions) || isset($filterActions))
        <div class="ds-table-toolbar__footer">
            @isset($actions)<div class="ds-table-toolbar__bulk">{{ $actions }}</div>@endisset
            @isset($filterActions)<div class="ds-table-toolbar__actions">{{ $filterActions }}</div>@endisset
        </div>
    @endif
</div>
