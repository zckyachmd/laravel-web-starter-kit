@props(['label', 'accessibleLabel' => null, 'triggerId' => null, 'detailId' => null, 'detailUrl' => null, 'detailLabel' => null, 'closeDetailLabel' => null, 'detailOpen' => false])

<div {{ $attributes->class(['ds-row-actions']) }}>
    @if ($detailId && $detailUrl && $detailLabel)
        <x-ui.button :href="$detailUrl" variant="ghost" size="sm" class="ds-row-details" :label="$detailOpen ? ($closeDetailLabel ?? $detailLabel) : $detailLabel" icon="chevron-down" :data-expanded="$detailOpen ? 'true' : 'false'" data-table-details-fallback />
        <x-ui.button
            icon="chevron-down"
            variant="ghost"
            :label="$detailLabel"
            size="sm"
            class="ds-row-details"
            :aria-controls="$detailId"
            :aria-expanded="$detailOpen ? 'true' : 'false'"
            data-table-details-toggle
            hidden
        />
    @else
        {{ $details ?? '' }}
    @endif
    <details data-listing-menu class="ds-action-menu">
        <summary @if ($triggerId) id="{{ $triggerId }}" @endif aria-label="{{ $accessibleLabel ?? $label }}"><x-ui.icon name="more-vertical" /></summary>
        <div class="ds-action-menu__items">{{ $slot }}</div>
    </details>
</div>
