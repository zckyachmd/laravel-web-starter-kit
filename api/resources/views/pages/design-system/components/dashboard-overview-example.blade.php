@php
    $copy = 'design-system.dashboard_overview.';
    $from = \Illuminate\Support\Carbon::parse($dashboardRange['from'])->locale(app()->getLocale());
    $to = \Illuminate\Support\Carbon::parse($dashboardRange['to'])->locale(app()->getLocale());
@endphp

<section id="dashboard-overview" aria-labelledby="dashboard-overview-title" class="grid gap-group">
    <header class="grid gap-field">
        <x-ui.heading id="dashboard-overview-title" level="2" size="section">{{ __($copy.'title') }}</x-ui.heading>
        <x-ui.text tone="muted">{{ __($copy.'description') }}</x-ui.text>
    </header>

    <section id="dashboard-overview-empty" aria-labelledby="dashboard-overview-empty-title" class="grid gap-field">
        <x-ui.heading id="dashboard-overview-empty-title" level="3" size="subsection">{{ __($copy.'empty') }}</x-ui.heading>
        <x-composite.state :title="__($copy.'empty_heading')" :level="4">
            <x-slot:icon><x-ui.icon name="monitor" /></x-slot:icon>
            <x-ui.text tone="muted">{{ __($copy.'empty_description') }}</x-ui.text>
            <x-ui.button :href="route('dev.workspace.help')" variant="outline" size="lg" leading-icon="book" class="justify-self-start">
                {{ __($copy.'help') }}
            </x-ui.button>
        </x-composite.state>
    </section>

    <section id="dashboard-overview-populated" aria-labelledby="dashboard-overview-populated-title" class="grid gap-field">
        <x-ui.heading id="dashboard-overview-populated-title" level="3" size="subsection">{{ __($copy.'populated') }}</x-ui.heading>
        <div class="ds-dashboard-overview__columns">
            <x-composite.card aria-labelledby="dashboard-overview-measure">
                <div class="flex flex-wrap items-start justify-between gap-field">
                    <x-ui.heading id="dashboard-overview-measure" level="4" size="label">{{ __($copy.'measure') }}</x-ui.heading>
                    <x-ui.badge variant="outline">{{ __($copy.'fixture') }}</x-ui.badge>
                </div>
                <p class="ui-heading ui-heading--display tabular-nums" data-dashboard-overview-count>{{ $dashboardCount }}</p>
                <x-ui.text tone="muted" size="sm">
                    {{ __($copy.'period') }}:
                    <time datetime="{{ $dashboardRange['from'] }}">{{ $from->translatedFormat('j M Y') }}</time>
                    –
                    <time datetime="{{ $dashboardRange['to'] }}">{{ $to->translatedFormat('j M Y') }}</time>
                </x-ui.text>
            </x-composite.card>

            <x-composite.card :title="__($copy.'next_step')" :description="__($copy.'action_description')" :level="4">
                <x-ui.button :href="route('dev.workspace.listings', $dashboardRange).'#listing-preview'" variant="outline" size="lg"
                    leading-icon="folder" class="justify-self-start">
                    {{ __($copy.'action') }}
                </x-ui.button>
            </x-composite.card>
        </div>
    </section>
</section>
