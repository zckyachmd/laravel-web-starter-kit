@props([
    'label' => null,
    'title' => null,
    'variant' => 'default',
    'position' => 'bottom-end',
    'duration' => 0,
    'dismissible' => true,
    'icon' => null,
])

@php
    $variant = in_array($variant, ['default', 'info', 'success', 'warning', 'danger'], true) ? $variant : 'default';
    $position = in_array($position, ['top-start', 'top-end', 'bottom-start', 'bottom-end', 'top-left', 'top-right', 'bottom-left', 'bottom-right'], true) ? $position : 'bottom-end';
    $duration = is_numeric($duration) && $duration > 0 ? (int) min(60000, max(5000, $duration)) : 0;
@endphp

<div data-ui-toast data-listing-toast data-toast-variant="{{ $variant }}" data-toast-position="{{ $position }}" data-toast-duration="{{ $duration }}" {{ $attributes->class(['ui-toast']) }}>
    <div class="ui-toast__inner">
        @if ($icon)
            <x-ui.icon :name="$icon" class="ui-toast__icon" />
        @endif
        <div class="ui-toast__content">
            <div role="{{ $variant === 'danger' ? 'alert' : 'status' }}" aria-atomic="true" data-toast-message>
                @if ($title)
                    <div class="ui-toast__title">{{ $title }}</div>
                @endif
                <div class="ui-toast__message">{{ $slot }}</div>
            </div>
            @isset($action)
                <div class="ui-toast__action">{{ $action }}</div>
            @endisset
        </div>
        @if ($dismissible)
            <x-ui.icon-button :label="$label ?? __('design-system.listings.dismiss')" size="sm" variant="ghost" class="ui-toast__close" data-ui-toast-close data-listing-dismiss hidden>
                <x-ui.icon name="x" />
            </x-ui.icon-button>
        @endif
    </div>
    <div class="ui-toast__stack-controls" data-toast-stack-controls hidden>
        <x-ui.button type="button" size="sm" variant="ghost" leading-icon="chevron-up" :aria-label="__('design-system.catalog.toast_stack_toggle')" aria-expanded="false" data-toast-stack-toggle>
            <span aria-hidden="true" data-toast-stack-count></span>
        </x-ui.button>
        <x-ui.icon-button :label="__('design-system.catalog.toast_stack_next')" size="sm" variant="ghost" data-toast-stack-next hidden>
            <x-ui.icon name="chevron-right" />
        </x-ui.icon-button>
    </div>
    @if ($duration > 0)
        <div class="ui-toast__progress" data-toast-progress aria-hidden="true" hidden>
            <div class="ui-toast__progress-fill" data-toast-progress-fill></div>
        </div>
    @endif
</div>
