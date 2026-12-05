@props(['label', 'text', 'popupId' => null, 'side' => 'top', 'textTrigger' => false])

@php($id = $popupId ?: 'tooltip-'.\Illuminate\Support\Str::uuid())

<span data-ui-tooltip data-tooltip-side="{{ in_array($side, ['top', 'bottom', 'left', 'right'], true) ? $side : 'top' }}" {{ $attributes->class(['ds-tooltip-trigger']) }}>
    @if ($textTrigger)
        <x-ui.button size="sm" variant="outline" :aria-describedby="$id" data-tooltip-trigger>{{ $label }}</x-ui.button>
    @else
        <x-ui.button :label="$label" variant="ghost" size="sm" class="ui-icon-button" :aria-describedby="$id" data-tooltip-trigger>
            {{ $slot }}
        </x-ui.button>
    @endif
    <span id="{{ $id }}" role="tooltip" class="ds-tooltip-bubble" data-tooltip-bubble hidden>{{ $text }}</span>
</span>
