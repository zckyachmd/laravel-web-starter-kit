@props([
    'label' => null,
    'title' => null,
    'variant' => 'default',
    'density' => 'comfortable',
    'position' => 'bottom-end',
    'duration' => 12000,
    'progress' => false,
    'dismissible' => true,
    'icon' => null,
])

@php
    $variant = in_array($variant, ['default', 'info', 'success', 'warning', 'danger'], true) ? $variant : 'default';
    $density = in_array($density, ['comfortable', 'compact'], true) ? $density : 'comfortable';
    $position = in_array($position, ['top-start', 'top-end', 'bottom-start', 'bottom-end', 'top-left', 'top-right', 'bottom-left', 'bottom-right'], true) ? $position : 'bottom-end';
    $duration ??= 12000;
    $duration = is_numeric($duration) && $duration > 0 ? (int) min(60000, max(5000, $duration)) : 0;
@endphp

<div data-ui-toast data-listing-toast data-toast-variant="{{ $variant }}" data-toast-density="{{ $density }}" data-toast-position="{{ $position }}" data-toast-duration="{{ $duration }}" data-toast-stack-label="{{ __('ui.toast_stack_label') }}" {{ $attributes->class(['ui-toast']) }}>
    <div class="ui-toast__inner">
        @if ($icon)
            <x-ui.icon :name="$icon" class="ui-toast__icon" />
        @endif
        <div class="ui-toast__content">
            <div role="{{ $variant === 'danger' ? 'alert' : 'status' }}" aria-atomic="true" data-toast-message>
                @if ($title)
                    <div class="ui-toast__title">{{ $title }}</div>
                @endif
                @if ($slot->isNotEmpty())
                    <div class="ui-toast__message">{{ $slot }}</div>
                @endif
            </div>
            @isset($action)
                <div class="ui-toast__action">{{ $action }}</div>
            @endisset
        </div>
        @if ($dismissible)
            <x-ui.button icon="x" :label="$label ?? __('workspace.listings.dismiss')" size="sm" variant="ghost" class="ui-toast__close" data-ui-toast-close data-listing-dismiss hidden />
        @endif
    </div>
    @if ($duration > 0 && $progress)
        <div class="ui-toast__progress" data-toast-progress aria-hidden="true" hidden>
            <div class="ui-toast__progress-fill" data-toast-progress-fill></div>
        </div>
    @endif
</div>
