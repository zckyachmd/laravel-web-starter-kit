<x-shell.specimen :title="__('workspace.help')">
    <div class="app-shell-page-heading">
        <x-ui.heading level="1" size="display">{{ __('workspace.help') }}</x-ui.heading>
    </div>
    <x-composite.card :title="__('workspace.help_heading')">
        <div class="grid gap-field">
            <x-ui.text>{{ __('workspace.help_description') }}</x-ui.text>
            <x-ui.text tone="muted">{{ __('workspace.fixture_note') }}</x-ui.text>
        </div>
    </x-composite.card>
</x-shell.specimen>
