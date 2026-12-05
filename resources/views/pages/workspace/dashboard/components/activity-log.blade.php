<x-composite.card id="workspace-log" :title="__('workspace.log')" :description="__('workspace.log_description')">
    <ul class="workspace-recent">
        @foreach ($events as $event)
            <li>
                <span class="workspace-metric__icon"><x-ui.icon :name="$event['icon']" size="sm" /></span>
                <span class="min-w-0">
                    <strong>{{ __('workspace.'.$event['label']) }}</strong>
                    <small>{{ $event['actor'] }}</small>
                </span>
                <span class="workspace-event-time">{{ $event['time'] }}</span>
            </li>
        @endforeach
    </ul>
    <details class="workspace-log-more">
        <summary>{{ __('workspace.view_log') }} <x-ui.icon name="chevron-right" size="sm" /></summary>
        <ul class="workspace-recent">
            <li>
                <span class="workspace-metric__icon"><x-ui.icon name="folder" size="sm" /></span>
                <span><strong>{{ __('workspace.library_updated') }}</strong><small>Nina Putri</small></span>
                <span class="workspace-event-time">{{ __('workspace.yesterday') }}</span>
            </li>
        </ul>
    </details>
</x-composite.card>
