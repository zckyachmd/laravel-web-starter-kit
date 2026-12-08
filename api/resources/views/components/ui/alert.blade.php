@props(['variant' => 'info', 'role' => null])

@php
    $variant = in_array($variant, ['info', 'success', 'warning', 'danger'], true) ? $variant : 'info';
    $role ??= $variant === 'danger' ? 'alert' : 'status';
@endphp

<div role="{{ $role }}" {{ $attributes->class(['ui-alert', 'ui-alert--'.$variant]) }}>
    <div class="ui-alert__content">{{ $slot }}</div>
</div>
