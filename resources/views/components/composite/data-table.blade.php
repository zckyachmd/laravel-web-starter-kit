@props(['label'])
<div role="region" aria-label="{{ $label }}" tabindex="0" {{ $attributes->class(['ds-table-region']) }}>
    <table class="ds-table">
        <caption class="sr-only">{{ $label }}</caption>
        <thead>{{ $head }}</thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
