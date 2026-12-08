<div class="ds-table-toolbar__actions" id="{{ $filterId }}-actions">
    @if ($resetUrl)
        <x-ui.button :href="$resetUrl" variant="ghost" leading-icon="filter-x" class="ds-toolbar-reset">
            {{ __('ui.table.clear_filters') }}
        </x-ui.button>
    @endif
    <x-ui.button type="submit" :form="$filterId" :leading-icon="$compactFilters ? null : 'filter'" :aria-label="__('ui.table.apply_filters')">
        {{ $actionLabel }}
    </x-ui.button>
</div>
