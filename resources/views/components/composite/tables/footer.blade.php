@props(['paginator'])
<div {{ $attributes->class(['ds-pagination']) }}>
    @isset($actions)<div class="ds-pagination__actions">{{ $actions }}</div>@endisset
    <div class="ds-pagination__meta">
        <p>{{ $paginator->total() === 0
            ? __('ui.table_empty_count')
            : __($paginator->firstItem() === $paginator->lastItem() ? 'ui.table_single_range' : 'ui.table_range', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</p>
        @isset($pageSize)<div>{{ $pageSize }}</div>@endisset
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
