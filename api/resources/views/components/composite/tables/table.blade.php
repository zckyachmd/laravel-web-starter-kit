@props(['id', 'label', 'filterAction' => null, 'filterLabel' => null, 'resetUrl' => null, 'paginator' => null, 'pageSizes' => [], 'query' => [], 'bulkForm' => null, 'compactFilters' => false, 'compactPager' => false])

@php
    $actionLabel = $compactFilters ? __('ui.table.apply_compact') : __('ui.table.apply_filters');
    $filterId = $id.'-filter';
    $pageSizeId = $id.'-per-page';
    $filterLabel = $filterLabel ?? __('ui.table.filter_label');
    $compactFilters = $compactFilters && isset($search) && (isset($filters) || isset($fields));
    $disclosureIds = array_filter([isset($filters) ? $filterId.'-primary' : null, isset($fields) ? $filterId.'-secondary' : null, $filterId.'-actions']);
@endphp

<div id="{{ $id }}" {{ $attributes->class(['ds-table-stack']) }}>
    @if ($filterAction || isset($actions))
        <div class="ds-table-toolbar" @if ($compactFilters && $filterAction) data-table-compact-filters @endif>
            @if ($filterAction)
                <form id="{{ $filterId }}" class="ds-table-toolbar__controls" method="get" action="{{ $filterAction }}" role="search" aria-label="{{ $filterLabel }}">
                    @isset($search)<div class="ds-table-toolbar__search">{{ $search }}</div>@endisset
                    @if ($compactFilters)
                        <x-ui.button variant="secondary" leading-icon="sliders" class="ds-table-toolbar__toggle"
                            data-table-filter-toggle :aria-controls="implode(' ', $disclosureIds)" hidden>
                            {{ __('ui.table.filter_toggle') }}
                            @if ($resetUrl)
                                <span class="ds-table-toolbar__active" aria-hidden="true"></span>
                                <span class="sr-only">{{ __('ui.table.filter_active') }}</span>
                            @endif
                        </x-ui.button>
                    @endif
                    @isset($filters)<div class="ds-table-toolbar__filters" id="{{ $filterId }}-primary">{{ $filters }}</div>@endisset
                    @isset($fields)<div class="ds-table-toolbar__fields" id="{{ $filterId }}-secondary">{{ $fields }}</div>@endisset
                    @if ($paginator)
                        <input type="hidden" name="per_page" value="{{ $paginator->perPage() }}">
                    @endif
                    {{ $filterContext ?? '' }}
                    @if ($compactFilters)@include('partials.composite.tables.filter-actions')@endif
                </form>
            @endif
            @if (isset($actions) || ($filterAction && ! $compactFilters))
                <div class="ds-table-toolbar__footer">
                    @isset($actions)<div class="ds-table-toolbar__bulk">{{ $actions }}</div>@endisset
                    @if ($filterAction && ! $compactFilters)@include('partials.composite.tables.filter-actions')@endif
                </div>
            @endif
        </div>
    @endif

    <div role="region" aria-label="{{ $label }}" tabindex="0" @if ($bulkForm) data-table-bulk-form="{{ $bulkForm }}" @endif class="ds-table-region">
        <table class="ds-table">
            <caption class="sr-only">{{ $label }}</caption>
            <thead>{{ $head }}</thead>
            <tbody>{{ $slot }}</tbody>
        </table>
        @isset($empty)<div class="ds-table-region__empty">{{ $empty }}</div>@endisset
    </div>

    @if ($paginator)
        <div @class(['ds-pagination', 'ds-pagination--compact' => $compactPager])>
            <div class="ds-pagination__meta">
                @if ($filterAction && $pageSizes)
                    <div>
                        <form method="get" action="{{ $filterAction }}" aria-label="{{ __('ui.table.page_size_form') }}" data-table-page-size class="ds-page-size">
                            @foreach (array_diff_key($query, ['page' => true, 'per_page' => true]) as $key => $value)
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach
                            <x-ui.label :for="$pageSizeId">{{ __('ui.table.page_size') }}</x-ui.label>
                            <x-ui.select :id="$pageSizeId" name="per_page" size="sm" data-table-page-size-select>
                                @foreach ($pageSizes as $option)
                                    <option value="{{ $option }}" @selected((string) $paginator->perPage() === (string) $option)>{{ $option }}</option>
                                @endforeach
                            </x-ui.select>
                            <x-ui.button type="submit" variant="secondary" size="sm" data-table-page-size-fallback>{{ __('ui.table.apply_page_size') }}</x-ui.button>
                        </form>
                    </div>
                @endif
                <p>{{ $compactPager && $paginator->total() > 0 ? __('ui.table.compact_range', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) : ($paginator->total() === 0
                    ? __('ui.table.empty_count')
                    : __($paginator->firstItem() === $paginator->lastItem() ? 'ui.table.single_range' : 'ui.table.range', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()])) }}</p>
                @if ($paginator->hasPages())
                    <nav class="ds-pagination__links" aria-label="{{ __('ui.table.pages') }}">
                        @if ($paginator->previousPageUrl())
                            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">@if ($compactPager)
                                <x-ui.icon name="chevron-left" size="sm" />
                                <span class="sr-only">{{ __('ui.table.prev') }}</span>
                            @else
                                {{ __('ui.table.prev') }}
                            @endif</a>
                        @else
                            <span aria-disabled="true">@if ($compactPager)
                                <x-ui.icon name="chevron-left" size="sm" />
                                <span class="sr-only">{{ __('ui.table.prev') }}</span>
                            @else
                                {{ __('ui.table.prev') }}
                            @endif</span>
                        @endif
                        <span aria-current="page">@if ($compactPager)
                            <span aria-hidden="true">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
                            <span class="sr-only">{{ __('ui.table.page_of', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>
                        @else
                            {{ __('ui.table.page_of', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}
                        @endif</span>
                        @if ($paginator->nextPageUrl())
                            <a href="{{ $paginator->nextPageUrl() }}" rel="next">@if ($compactPager)
                                <x-ui.icon name="chevron-right" size="sm" />
                                <span class="sr-only">{{ __('ui.table.next') }}</span>
                            @else
                                {{ __('ui.table.next') }}
                            @endif</a>
                        @else
                            <span aria-disabled="true">@if ($compactPager)
                                <x-ui.icon name="chevron-right" size="sm" />
                                <span class="sr-only">{{ __('ui.table.next') }}</span>
                            @else
                                {{ __('ui.table.next') }}
                            @endif</span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    @endif
</div>
