<div class="workspace-metrics">
    @foreach ($metrics as $metric)
        <x-composite.card>
            <div class="workspace-metric">
                <x-ui.heading level="2" size="label">{{ $metric['label'] }}</x-ui.heading>
                <div class="workspace-metric__icon"><x-ui.icon :name="$metric['icon']" /></div>
                <strong>{{ $metric['value'] }}</strong>
                @if ($loop->last)
                    <span class="sr-only">{{ __('workspace-preview.dashboard.access_kpi_scope') }}</span>
                @endif
                <x-ui.text size="sm" tone="muted">{{ $metric['description'] }}</x-ui.text>
            </div>
        </x-composite.card>
    @endforeach
</div>
