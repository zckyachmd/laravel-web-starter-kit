<x-shell.workspace :title="__('workspace.listing_page')" preview :locale-query="$query + ($mode && $selected ? ['mode' => $mode, 'row' => $selected['id']] : [])">
    <div class="app-shell-page-heading app-shell-directory-heading">
        <div class="grid gap-field">
            <x-ui.heading level="1" size="display">{{ __('workspace.listing_page') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('workspace.listing_description') }}</x-ui.text>
        </div>
        @unless ($mode === 'create')
            <x-ui.button :href="route('dev.workspace.listings', $query + ['mode' => 'create'])" leading-icon="plus">{{ __('workspace.new_workspace') }}</x-ui.button>
        @endunless
    </div>
    <x-composite.card class="app-shell-listing-card">
        @include('pages.design-system.components.listings')
    </x-composite.card>
</x-shell.workspace>
