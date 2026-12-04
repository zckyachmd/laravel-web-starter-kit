@props(['required' => false])

<label {{ $attributes->class(['ui-label']) }}>
    {{ $slot }}
    @if ($required)
        <span class="ui-label__required" aria-hidden="true">*</span>
        <span class="sr-only">{{ __('design-system.required') }}</span>
    @endif
</label>
