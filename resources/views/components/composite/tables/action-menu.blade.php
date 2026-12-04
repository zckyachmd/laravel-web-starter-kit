@props(['label', 'accessibleLabel' => null])
<div {{ $attributes->class(['ds-row-actions']) }}>
    {{ $details ?? '' }}
    <details data-listing-menu class="ds-action-menu">
        <summary aria-label="{{ $accessibleLabel ?? $label }}"><x-ui.icon name="more-vertical" /></summary>
        <div class="ds-action-menu__items">{{ $slot }}</div>
    </details>
</div>
