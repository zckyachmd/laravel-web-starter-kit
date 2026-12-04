@props(['label' => __('design-system.loading'), 'decorative' => false])

<span
    @if ($decorative) aria-hidden="true" @else role="status" aria-label="{{ $label }}" @endif
    {{ $attributes->class(['ui-spinner']) }}
></span>
