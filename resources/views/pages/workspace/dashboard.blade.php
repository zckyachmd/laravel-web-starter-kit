@php
    $preview ??= false;
    $updates = [3, 7, 5, 8, 6, 11, 8];
    $access = [1, 3, 2, 4, 3, 6, 4];
    $metrics = [
        ['label' => __('workspace.total'), 'value' => 12, 'description' => __('workspace.total_note'), 'icon' => 'sliders'],
        ['label' => __('workspace.active'), 'value' => 9, 'description' => __('workspace.active_note'), 'icon' => 'check'],
        ['label' => __('workspace.archived'), 'value' => 3, 'description' => __('workspace.archived_note'), 'icon' => 'clock'],
        ['label' => __('workspace.access_changes'), 'value' => array_sum($access), 'description' => __('workspace.week_note'), 'icon' => 'sliders'],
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
    $seriesTwo = $chartPath($access);
@endphp

<x-shell.workspace :title="__('workspace.dashboard')" :$preview>
    <div class="app-shell-page-heading app-shell-dashboard-heading">
        <div class="grid gap-field">
            <x-ui.heading level="1" size="display">{{ __('workspace.dashboard') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('workspace.dashboard_description') }}</x-ui.text>
        </div>
        @if ($preview)
            <x-ui.button :href="route('dev.workspace.listings')" leading-icon="sliders">{{ __('workspace.listings') }}</x-ui.button>
        @else
            <x-ui.button :href="route('dashboard.help')" leading-icon="info" variant="outline">{{ __('workspace.help') }}</x-ui.button>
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
                        <x-ui.text size="sm" tone="muted">{{ $metric['description'] }}</x-ui.text>
                    </div>
                </x-composite.card>
            @endforeach
        </div>
        <div class="app-shell-dashboard-grid">
            <x-composite.card :title="__('workspace.activity')" :description="__('workspace.activity_description')">
                <figure class="app-shell-chart">
                    <svg viewBox="0 0 280 104" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                        <path class="app-shell-chart__grid" d="M8 8H272M8 30H272M8 52H272M8 74H272M8 96H272" />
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
                                <tr><th scope="row">{{ $day }}</th><td>{{ $updates[$index] }}</td><td>{{ $access[$index] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </details>
            </x-composite.card>
            <x-composite.card :title="__('workspace.log')" :description="__('workspace.log_description')">
                <ul class="app-shell-recent">
                    @foreach ($records as $record)
                        <li>
                            <span class="app-shell-metric__icon"><x-ui.icon name="clock" /></span>
                            <span class="min-w-0">
                                <span>{{ __('workspace.activity_item', ['name' => $record['name']]) }}</span>
                                <time datetime="{{ $record['updated'] }}">{{ $record['updated'] }}</time>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </x-composite.card>
        </div>
        <x-composite.card class="app-shell-dashboard-recent" :title="__('workspace.recent')" :description="__('workspace.recent_description')">
            <x-composite.tables.table id="workspace-recent" :label="__('workspace.recent')">
                <x-slot:head>
                    <tr>
                        <th scope="col">{{ __('design-system.listings.name') }}</th>
                        <th scope="col">{{ __('design-system.listings.status') }}</th>
                        <th scope="col">{{ __('design-system.listings.updated') }}</th>
                    </tr>
                </x-slot:head>
                @foreach ($records as $record)
                    <tr>
                        <th scope="row">
                            <a class="ds-text-link" href="{{ route('dev.workspace.listings', ['mode' => 'detail', 'row' => $record['id']]) }}#listing-row-{{ $record['id'] }}">{{ $record['name'] }}</a>
                        </th>
                        <td><x-ui.badge variant="default">{{ __('design-system.listings.'.$record['status']) }}</x-ui.badge></td>
                        <td><time datetime="{{ $record['updated'] }}">{{ $record['updated'] }}</time></td>
                    </tr>
                @endforeach
            </x-composite.tables.table>
            <x-ui.button :href="route('dev.workspace.listings')" trailing-icon="chevron-right" variant="ghost">{{ __('workspace.listings') }}</x-ui.button>
        </x-composite.card>
    @else
        <x-composite.card>
            <x-composite.state :title="__('workspace.no_data_heading')">
                <x-slot:icon><x-ui.icon name="monitor" /></x-slot:icon>
                <x-ui.text tone="muted">{{ __('workspace.no_data_description') }}</x-ui.text>
                <x-slot:actions>
                    <x-ui.button :href="route('dashboard.help')" variant="outline" trailing-icon="chevron-right">{{ __('workspace.help') }}</x-ui.button>
                </x-slot:actions>
            </x-composite.state>
        </x-composite.card>
    @endif
</x-shell.workspace>
