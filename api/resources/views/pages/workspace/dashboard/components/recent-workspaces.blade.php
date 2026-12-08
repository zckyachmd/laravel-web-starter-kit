<x-composite.card class="workspace-dashboard-recent">
    <header class="workspace-recent-heading">
        <div>
            <x-ui.heading level="2" size="section">{{ __('workspace-preview.dashboard.recent') }}</x-ui.heading>
            <x-ui.text tone="muted" size="sm">{{ __('workspace-preview.dashboard.recent_description') }}</x-ui.text>
        </div>
        <x-ui.button :href="route('dev.workspace.listings')" trailing-icon="chevron-right" variant="outline" size="sm">{{ __('workspace-preview.dashboard.view_all') }}</x-ui.button>
    </header>
    <x-composite.tables.table id="workspace-recent" :label="__('workspace-preview.dashboard.recent')">
        <x-slot:head>
            <tr>
                <th scope="col">{{ __('workspace-preview.directory.name') }}</th>
                <th scope="col" class="workspace-listing-status">{{ __('workspace-preview.listings.status') }}</th>
                <th scope="col" class="workspace-listing-meta">{{ __('workspace-preview.listings.access') }}</th>
                <th scope="col" class="workspace-listing-meta">{{ __('workspace-preview.directory.owner') }}</th>
                <th scope="col" class="hidden sm:table-cell">{{ __('workspace-preview.listings.updated') }}</th>
                <th scope="col" class="ds-table__control ds-table__actions"><span>{{ __('workspace-preview.listings.actions') }}</span></th>
            </tr>
        </x-slot:head>
        @foreach ($records as $row)
            <tr>
                <th scope="row">@include('pages.workspace.components.row-identity')</th>
                @include('pages.workspace.components.row-meta')
                <td class="ds-table__control">
                    <x-composite.tables.action-menu :label="__('workspace-preview.listings.actions')" :accessible-label="__('workspace-preview.listings.actions_for', ['name' => $row['name']])">
                        <a href="{{ route('dev.workspace.listings', ['mode' => 'detail', 'row' => $row['id']]) }}#listing-row-{{ $row['id'] }}">{{ __('workspace-preview.listings.details_for', ['name' => $row['name']]) }}</a>
                        <a href="{{ route('dev.workspace.listings', ['mode' => 'edit', 'row' => $row['id']]) }}">{{ __('workspace-preview.listings.edit') }}</a>
                    </x-composite.tables.action-menu>
                </td>
            </tr>
        @endforeach
    </x-composite.tables.table>
</x-composite.card>
