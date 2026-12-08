@props(['keys'])

@php
    $platformKeys = [
        'mod' => ['Ctrl', '⌘', 'ui.keyboard.control', 'ui.keyboard.command'],
        'enter' => ['Enter', '↵', 'ui.keyboard.enter', 'ui.keyboard.return'],
    ];
    $staticKeys = [
        'escape' => ['Esc', 'ui.keyboard.escape'],
        'up' => ['↑', 'ui.keyboard.up'],
        'down' => ['↓', 'ui.keyboard.down'],
    ];
@endphp

<kbd {{ $attributes->class('ui-kbd') }}>
    @foreach ($keys as $key)
        @if (isset($platformKeys[$key]))
            @php([$legend, $appleLegend, $label, $appleLabel] = $platformKeys[$key])
            <span data-ui-kbd-native="{{ $appleLegend }}" aria-hidden="true">{{ $legend }}</span>
            <span class="sr-only" data-ui-kbd-native="{{ __($appleLabel) }}">{{ __($label) }}</span>
        @elseif (isset($staticKeys[$key]))
            <span aria-hidden="true">{{ $staticKeys[$key][0] }}</span>
            <span class="sr-only">{{ __($staticKeys[$key][1]) }}</span>
        @else
            <span>{{ $key }}</span>
        @endif
    @endforeach
</kbd>
