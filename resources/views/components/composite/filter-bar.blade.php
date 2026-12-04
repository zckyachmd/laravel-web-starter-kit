@props(['action', 'label'])
<form method="get" action="{{ $action }}" role="search" aria-label="{{ $label }}" {{ $attributes->class(['ds-filter-bar']) }}>
    {{ $slot }}
</form>
