@props(['label' => __('ui.loading'), 'decorative' => false])

<span
    @if ($decorative) aria-hidden="true" @else role="status" aria-label="{{ $label }}" @endif
    {{ $attributes->class(['ui-spinner']) }}
></span>
