@php
    $preview ??= false;
    if ($preview) {
        $updates = [3, 7, 5, 8, 6, 11, 8];
        // The chart counts changes per day; the KPI counts the distinct sample rules changed this week.
        $rulesChangedByDay = [[1], [1, 2, 3], [2, 3], [1, 3, 4, 5], [3, 4, 6], [1, 2, 3, 5, 6, 7, 8], [2, 5, 7, 8]];
        $accessChanges = array_map(count(...), $rulesChangedByDay);
        $accessTotal = count(array_unique(array_merge(...$rulesChangedByDay)));
        $events = [
            ['label' => 'access_updated', 'actor' => 'Alya Maulana', 'time' => '10.24', 'icon' => 'shield'],
            ['label' => 'design_updated', 'actor' => 'Raka Aditya', 'time' => '09.19', 'icon' => 'layers'],
            ['label' => 'research_archived', 'actor' => 'M. Fikri', 'time' => __('workspace.yesterday'), 'icon' => 'archive'],
        ];
        $metrics = [
            ['label' => __('workspace.total'), 'value' => 12, 'description' => __('workspace.total_note'), 'icon' => 'layers'],
            ['label' => __('workspace.active'), 'value' => 9, 'description' => __('workspace.active_note'), 'icon' => 'activity'],
            ['label' => __('workspace.archived'), 'value' => 3, 'description' => __('workspace.archived_note'), 'icon' => 'archive'],
            ['label' => __('workspace.access_changes'), 'value' => $accessTotal, 'description' => __('workspace.week_note'), 'icon' => 'shield'],
        ];
        $days = [__('workspace.mon'), __('workspace.tue'), __('workspace.wed'), __('workspace.thu'), __('workspace.fri'), __('workspace.sat'), __('workspace.sun')];
        $chartPath = function (array $series): string {
            $lastX = 8;
            $lastY = 96 - $series[0] * 7;
            $path = "M{$lastX} {$lastY}";
            foreach (array_slice($series, 1) as $index => $value) {
                $x = 52 + $index * 44;
                $y = 96 - $value * 7;
                $path .= ' C'.($lastX + 16)." {$lastY} ".($x - 16)." {$y} {$x} {$y}";
                $lastX = $x;
                $lastY = $y;
            }

            return $path;
        };
        $seriesOne = $chartPath($updates);
        $seriesTwo = $chartPath($accessChanges);
    }
@endphp

<x-shell.workspace :title="__('workspace.dashboard')" :$preview>
    <div class="app-shell-page-heading app-shell-dashboard-heading">
        <div class="grid gap-field">
            <x-ui.heading level="1" size="display">{{ __('workspace.dashboard') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('workspace.dashboard_description') }}</x-ui.text>
        </div>
        @if ($preview)
            <div class="app-shell-hero-actions">
                <details class="app-shell-utility app-shell-period">
                    <summary class="ui-button ui-button--outline ui-button--md">
                        <x-ui.icon name="clock" size="sm" />
                        {{ __('workspace.seven_days') }}
                        <x-ui.icon name="chevron-down" size="sm" />
                    </summary>
                    <div class="app-shell-utility__surface">
                        <a class="ds-text-link" href="#workspace-activity">{{ __('workspace.activity') }}</a>
                    </div>
                </details>
                <x-ui.button :href="route('dev.workspace.listings')" leading-icon="folder">{{ __('workspace.listing_page') }}</x-ui.button>
            </div>
        @endif
    </div>
    @if ($preview)
        <div class="app-shell-metrics">
            @foreach ($metrics as $metric)
                <x-composite.card>
                    <div class="app-shell-metric">
                        <x-ui.heading level="2" size="label">{{ $metric['label'] }}</x-ui.heading>
                        <div class="app-shell-metric__icon"><x-ui.icon :name="$metric['icon']" /></div>
                        <strong>{{ $metric['value'] }}</strong>
                        @if ($loop->last)
                            <span class="sr-only">{{ __('workspace.access_kpi_scope') }}</span>
                        @endif
                        <x-ui.text size="sm" tone="muted">{{ $metric['description'] }}</x-ui.text>
                    </div>
                </x-composite.card>
            @endforeach
        </div>
        <div class="app-shell-dashboard-grid">
            <x-composite.card id="workspace-activity" :title="__('workspace.activity')" :description="__('workspace.activity_description')" class="app-shell-activity-card">
                <span class="app-shell-chart__period">{{ __('workspace.seven_days_short') }}</span>
                <figure class="app-shell-chart">
                    <div class="app-shell-chart__axis" aria-hidden="true"><span>12</span><span>9</span><span>6</span><span>3</span><span>0</span></div>
                    <svg viewBox="4 5 269 94" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                        <path class="app-shell-chart__grid" d="M8 12H272M8 33H272M8 54H272M8 75H272M8 96H272" />
                        <path class="app-shell-chart__fill" d="{{ $seriesOne }} V96 H8 Z" />
                        <path class="app-shell-chart__line" d="{{ $seriesOne }}" />
                        <path class="app-shell-chart__line app-shell-chart__line--secondary" d="{{ $seriesTwo }}" />
                    </svg>
                    <div class="app-shell-chart__days" aria-hidden="true">
                        @foreach ($days as $day)
                            <span>{{ $day }}</span>
                        @endforeach
                    </div>
                    <figcaption class="app-shell-chart__legend" aria-hidden="true">
                        <span>{{ __('workspace.updates') }}</span>
                        <span>{{ __('workspace.access_changes') }}</span>
                    </figcaption>
                </figure>
                <details class="app-shell-chart__data">
                    <summary>{{ __('workspace.chart_data') }}</summary>
                    <table>
                        <thead><tr><th scope="col">{{ __('workspace.day') }}</th><th scope="col">{{ __('workspace.updates') }}</th><th scope="col">{{ __('workspace.access_changes') }}</th></tr></thead>
                        <tbody>
                            @foreach ($days as $index => $day)
                                <tr><th scope="row">{{ $day }}</th><td>{{ $updates[$index] }}</td><td>{{ $accessChanges[$index] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </details>
            </x-composite.card>
            <x-composite.card id="workspace-log" :title="__('workspace.log')" :description="__('workspace.log_description')">
                <ul class="app-shell-recent">
                    @foreach ($events as $event)
                        <li>
                            <span class="app-shell-metric__icon"><x-ui.icon :name="$event['icon']" size="sm" /></span>
                            <span class="min-w-0">
                                <strong>{{ __('workspace.'.$event['label']) }}</strong>
                                <small>{{ $event['actor'] }}</small>
                            </span>
                            <span class="app-shell-event-time">{{ $event['time'] }}</span>
                        </li>
                    @endforeach
                </ul>
                <details class="app-shell-log-more">
                    <summary>{{ __('workspace.view_log') }} <x-ui.icon name="chevron-right" size="sm" /></summary>
                    <ul class="app-shell-recent">
                        <li>
                            <span class="app-shell-metric__icon"><x-ui.icon name="folder" size="sm" /></span>
                            <span><strong>{{ __('workspace.library_updated') }}</strong><small>Nina Putri</small></span>
                            <span class="app-shell-event-time">{{ __('workspace.yesterday') }}</span>
                        </li>
                    </ul>
                </details>
            </x-composite.card>
        </div>
        <x-composite.card class="app-shell-dashboard-recent">
            <header class="app-shell-recent-heading">
                <div>
                    <x-ui.heading level="2" size="section">{{ __('workspace.recent') }}</x-ui.heading>
                    <x-ui.text tone="muted" size="sm">{{ __('workspace.recent_description') }}</x-ui.text>
                </div>
                <x-ui.button :href="route('dev.workspace.listings')" trailing-icon="chevron-right" variant="outline" size="sm">{{ __('workspace.view_all') }}</x-ui.button>
            </header>
            <x-composite.tables.table id="workspace-recent" :label="__('workspace.recent')">
                <x-slot:head>
                    <tr>
                        <th scope="col">{{ __('workspace.name') }}</th>
                        <th scope="col" class="app-shell-listing-status">{{ __('design-system.listings.status') }}</th>
                        <th scope="col" class="app-shell-listing-meta">{{ __('design-system.listings.access') }}</th>
                        <th scope="col" class="app-shell-listing-meta">{{ __('workspace.owner') }}</th>
                        <th scope="col" class="hidden sm:table-cell">{{ __('design-system.listings.updated') }}</th>
                        <th scope="col" class="ds-table__control ds-table__actions">{{ __('design-system.listings.actions') }}</th>
                    </tr>
                </x-slot:head>
                @foreach ($records as $row)
                    <tr>
                        <th scope="row">@include('pages.workspace.row-identity')</th>
                        @include('pages.workspace.row-meta')
                        <td class="ds-table__control">
                            <x-composite.tables.action-menu :label="__('design-system.listings.actions')" :accessible-label="__('design-system.listings.actions_for', ['name' => $row['name']])">
                                <a href="{{ route('dev.workspace.listings', ['mode' => 'detail', 'row' => $row['id']]) }}#listing-row-{{ $row['id'] }}">{{ __('design-system.listings.details_for', ['name' => $row['name']]) }}</a>
                                <a href="{{ route('dev.workspace.listings', ['mode' => 'edit', 'row' => $row['id']]) }}">{{ __('design-system.listings.edit') }}</a>
                            </x-composite.tables.action-menu>
                        </td>
                    </tr>
                @endforeach
            </x-composite.tables.table>
        </x-composite.card>
    @else
        <x-composite.state :title="__('workspace.no_data_heading')">
            <x-slot:icon><x-ui.icon name="monitor" /></x-slot:icon>
            <x-ui.text tone="muted">{{ __('workspace.no_data_description') }}</x-ui.text>
        </x-composite.state>
    @endif
</x-shell.workspace>
