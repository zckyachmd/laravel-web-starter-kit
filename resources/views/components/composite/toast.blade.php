@props(['label'])
<div data-listing-toast role="status" {{ $attributes->class(['ds-toast']) }}>
    <div class="ds-toast__message">{{ $slot }}</div>
    <x-ui.button variant="ghost" size="sm" data-listing-dismiss hidden>{{ $label }}</x-ui.button>
</div>
