@php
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
@endphp

@include('pages.workspace.dashboard.components.metrics')
<div class="workspace-dashboard-grid">
    @include('pages.workspace.dashboard.components.activity-chart')
    @include('pages.workspace.dashboard.components.activity-log')
</div>
@include('pages.workspace.dashboard.components.recent-workspaces')
