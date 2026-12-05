<x-composite.card id="workspace-activity" :title="__('workspace.activity')" :description="__('workspace.activity_description')" class="workspace-activity-card">
    <span class="workspace-chart__period">{{ __('workspace.seven_days_short') }}</span>
    <figure class="workspace-chart">
        <div class="workspace-chart__axis" aria-hidden="true"><span>12</span><span>9</span><span>6</span><span>3</span><span>0</span></div>
        <svg viewBox="4 5 269 94" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <path class="workspace-chart__grid" d="M8 12H272M8 33H272M8 54H272M8 75H272M8 96H272" />
            <path class="workspace-chart__fill" d="{{ $seriesOne }} V96 H8 Z" />
            <path class="workspace-chart__line" d="{{ $seriesOne }}" />
            <path class="workspace-chart__line workspace-chart__line--secondary" d="{{ $seriesTwo }}" />
        </svg>
        <div class="workspace-chart__days" aria-hidden="true">
            @foreach ($days as $day)
                <span>{{ $day }}</span>
            @endforeach
        </div>
        <figcaption class="workspace-chart__legend" aria-hidden="true">
            <span>{{ __('workspace.updates') }}</span>
            <span>{{ __('workspace.access_changes') }}</span>
        </figcaption>
    </figure>
    <details class="workspace-chart__data">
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
