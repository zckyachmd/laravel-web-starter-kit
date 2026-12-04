@props(['label', 'accessibleLabel' => null])
<details data-listing-menu {{ $attributes->class(['ds-action-menu']) }}>
    <summary aria-label="{{ $accessibleLabel ?? $label }}"><x-ui.icon name="more-vertical" /></summary>
    <div class="ds-action-menu__items">{{ $slot }}</div>
</details>
