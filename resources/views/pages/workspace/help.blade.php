<x-shell.workspace :title="__('workspace.help')" :preview="$preview ?? false">
    <div class="app-shell-page-heading">
        <x-ui.heading level="1" size="display">{{ __('workspace.help') }}</x-ui.heading>
    </div>
    <x-composite.card :title="__('workspace.help_heading')">
        <div class="grid gap-field">
            <x-ui.text>{{ __('workspace.help_description') }}</x-ui.text>
            @if ($preview ?? false)
                <x-ui.text tone="muted">{{ __('workspace.fixture_note') }}</x-ui.text>
            @endif
        </div>
    </x-composite.card>
</x-shell.workspace>
