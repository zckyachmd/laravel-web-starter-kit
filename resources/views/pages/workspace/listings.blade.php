<x-shell.specimen :title="__('workspace.listings')">
    <div class="app-shell-page-heading">
        <div class="grid gap-field">
            <x-ui.heading level="1" size="display">{{ __('workspace.listings') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('workspace.listing_description') }}</x-ui.text>
        </div>
    </div>
    @include('pages.design-system.components.listings')
</x-shell.specimen>
