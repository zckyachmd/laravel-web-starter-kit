<x-pages::workspace.components.admin-shell :title="__('workspace.listing_page')" preview :page-assets="['resources/css/pages/workspace/listings.css', 'resources/js/pages/workspace/listings.js']" :locale-query="$query + ($mode && $selected ? ['mode' => $mode, 'row' => $selected['id']] : [])">
    <div class="app-shell-page-heading workspace-directory-heading">
        <div class="grid gap-field">
            <x-ui.heading level="1" size="display">{{ __('workspace.listing_page') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('workspace.listing_description') }}</x-ui.text>
        </div>
        @unless ($mode === 'create')
            <x-ui.button :href="route('dev.workspace.listings', $query + ['mode' => 'create'])" leading-icon="plus">{{ __('workspace.new_workspace') }}</x-ui.button>
        @endunless
    </div>
    <x-composite.card class="workspace-listing-card">
        @include('pages.workspace.components.listings-preview')
    </x-composite.card>
</x-pages::workspace.components.admin-shell>
