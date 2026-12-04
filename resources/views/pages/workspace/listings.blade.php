<x-shell.workspace :title="__('workspace.listing_page')" preview :locale-query="$query + ($mode && $selected ? ['mode' => $mode, 'row' => $selected['id']] : [])">
    <div class="app-shell-page-heading">
        <div class="grid gap-field">
            <x-ui.heading level="1" size="display">{{ __('workspace.listing_page') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('workspace.listing_description') }}</x-ui.text>
        </div>
    </div>
    <x-composite.card class="app-shell-listing-card">
        @include('pages.design-system.components.listings')
    </x-composite.card>
</x-shell.workspace>
