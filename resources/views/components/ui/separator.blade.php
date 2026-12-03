@props(['orientation' => 'horizontal'])

@if ($orientation === 'vertical')
    <div role="separator" aria-orientation="vertical" {{ $attributes->class(['ui-separator', 'ui-separator--vertical']) }}></div>
@else
    <hr role="separator" aria-orientation="horizontal" {{ $attributes->class(['ui-separator']) }}>
@endif
