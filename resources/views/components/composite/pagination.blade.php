@props(['paginator'])
@if ($paginator->hasPages())
<nav aria-label="{{ __('listings.pagination') }}" {{ $attributes->class(['ds-pagination']) }}>
    @if ($paginator->previousPageUrl())
        <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('listings.previous') }}</a>
    @else
        <span aria-disabled="true">{{ __('listings.previous') }}</span>
    @endif
    <span aria-current="page">{{ __('listings.page_of', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>
    @if ($paginator->nextPageUrl())
        <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('listings.next') }}</a>
    @else
        <span aria-disabled="true">{{ __('listings.next') }}</span>
    @endif
</nav>
@endif
