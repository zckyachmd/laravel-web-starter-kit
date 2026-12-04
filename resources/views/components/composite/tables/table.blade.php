@props(['id', 'label', 'filterAction' => null, 'filterLabel' => null, 'resetUrl' => null, 'paginator' => null, 'pageSizes' => [], 'query' => [], 'bulkForm' => null])

@php
    $filterId = $id.'-filter';
    $pageSizeId = $id.'-per-page';
    $filterLabel = $filterLabel ?? __('ui.table_filter_label');
@endphp

<div id="{{ $id }}" {{ $attributes->class(['ds-table-stack']) }}>
    @if ($filterAction || isset($actions))
        <div class="ds-table-toolbar">
            @if ($filterAction)
                <form id="{{ $filterId }}" class="ds-table-toolbar__controls" method="get" action="{{ $filterAction }}" role="search" aria-label="{{ $filterLabel }}">
                    @isset($search)<div class="ds-table-toolbar__search">{{ $search }}</div>@endisset
                    @isset($filters)<div class="ds-table-toolbar__filters">{{ $filters }}</div>@endisset
                    @isset($fields)<div class="ds-table-toolbar__fields">{{ $fields }}</div>@endisset
                    @if ($paginator)
                        <input type="hidden" name="per_page" value="{{ $paginator->perPage() }}">
                    @endif
                    {{ $filterContext ?? '' }}
                </form>
            @endif
            @if (isset($actions) || $filterAction)
                <div class="ds-table-toolbar__footer">
                    @isset($actions)<div class="ds-table-toolbar__bulk">{{ $actions }}</div>@endisset
                    @if ($filterAction)
                        <div class="ds-table-toolbar__actions">
                            @if ($resetUrl)
                                <a class="ds-toolbar-reset" href="{{ $resetUrl }}">
                                    <x-ui.icon name="filter-x" size="sm" />
                                    {{ __('ui.table_clear_filters') }}
                                </a>
                            @endif
                            <x-ui.button type="submit" :form="$filterId">
                                <x-ui.icon name="filter" size="sm" />
                                {{ __('ui.table_apply_filters') }}
                            </x-ui.button>
                        </div>
                    @endif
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
        <div class="ds-pagination">
            <div class="ds-pagination__meta">
                @if ($filterAction && $pageSizes)
                    <div>
                        <form method="get" action="{{ $filterAction }}" aria-label="{{ __('ui.table_page_size_form') }}" data-table-page-size class="ds-page-size">
                            @foreach (array_diff_key($query, ['page' => true, 'per_page' => true]) as $key => $value)
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach
                            <x-ui.label :for="$pageSizeId">{{ __('ui.table_page_size') }}</x-ui.label>
                            <x-ui.select :id="$pageSizeId" name="per_page" size="sm" data-table-page-size-select>
                                @foreach ($pageSizes as $option)
                                    <option value="{{ $option }}" @selected((string) $paginator->perPage() === (string) $option)>{{ $option }}</option>
                                @endforeach
                            </x-ui.select>
                            <x-ui.button type="submit" variant="secondary" size="sm" data-table-page-size-fallback>{{ __('ui.table_apply_page_size') }}</x-ui.button>
                        </form>
                    </div>
                @endif
                <p>{{ $paginator->total() === 0
                    ? __('ui.table_empty_count')
                    : __($paginator->firstItem() === $paginator->lastItem() ? 'ui.table_single_range' : 'ui.table_range', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</p>
                @if ($paginator->hasPages())
                    <nav class="ds-pagination__links" aria-label="{{ __('ui.table_pages') }}">
                        @if ($paginator->previousPageUrl())
                            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('ui.table_prev') }}</a>
                        @else
                            <span aria-disabled="true">{{ __('ui.table_prev') }}</span>
                        @endif
                        <span aria-current="page">{{ __('ui.table_page_of', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>
                        @if ($paginator->nextPageUrl())
                            <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('ui.table_next') }}</a>
                        @else
                            <span aria-disabled="true">{{ __('ui.table_next') }}</span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    @endif
</div>
