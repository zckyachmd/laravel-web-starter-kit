@props(['label', 'bulkForm' => null])
<div role="region" aria-label="{{ $label }}" tabindex="0" @if ($bulkForm) data-table-bulk-form="{{ $bulkForm }}" @endif {{ $attributes->class(['ds-table-region']) }}>
    <table class="ds-table">
        <caption class="sr-only">{{ $label }}</caption>
        <thead>{{ $head }}</thead>
        <tbody>{{ $slot }}</tbody>
    </table>
    @isset($empty)<div class="ds-table-region__empty">{{ $empty }}</div>@endisset
</div>
