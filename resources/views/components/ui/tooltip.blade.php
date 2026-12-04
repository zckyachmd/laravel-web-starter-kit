@props(['label', 'text', 'popupId' => null])

@php($id = $popupId ?: 'tooltip-'.\Illuminate\Support\Str::uuid())

<span data-ui-tooltip {{ $attributes->class(['ds-tooltip-trigger']) }}>
    <x-ui.icon-button :label="$label" size="sm" :aria-describedby="$id" data-tooltip-trigger>
        {{ $slot }}
    </x-ui.icon-button>
    <span id="{{ $id }}" role="tooltip" class="ds-tooltip-bubble" data-tooltip-bubble hidden>{{ $text }}</span>
</span>
