<section aria-labelledby="state-examples" class="grid gap-group">
    <div class="grid gap-field">
        <x-ui.heading id="state-examples" level="2" size="section">{{ __('design-system.catalog.feedback_title') }}</x-ui.heading>
        <x-ui.text tone="muted">{{ __('design-system.catalog.feedback_intro') }}</x-ui.text>
    </div>
    <div class="grid items-start gap-group lg:grid-cols-3">
        @foreach (['empty', 'error', 'forbidden'] as $variant)
            <x-composite.card>
                <x-composite.state :variant="$variant" presentation="plain" :level="3" :title="__('design-system.catalog.state_'.$variant)">
                    <x-ui.text size="sm" tone="muted">{{ __('design-system.catalog.state_'.$variant.'_hint') }}</x-ui.text>
                </x-composite.state>
            </x-composite.card>
        @endforeach
    </div>
    <div id="toast-examples" class="grid gap-field">
        <x-ui.heading level="3" size="subsection">Toast</x-ui.heading>
        <div><x-ui.button id="toast-example-trigger" variant="outline" :href="route('dev.design-system', $query + ['toast_preview' => '1']).'#toast-examples'">{{ __('design-system.catalog.show_toast') }}</x-ui.button></div>
        @if ($toastPreview)
            <x-composite.toast :label="__('design-system.listings.dismiss')" data-toast-return="toast-example-trigger">{{ __('design-system.listings.preview_result') }}</x-composite.toast>
        @endif
    </div>
    <div id="separator-examples" class="grid gap-field">
        <x-ui.heading level="3" size="subsection">{{ __('design-system.catalog.separators') }}</x-ui.heading>
        <x-ui.separator />
        <div class="flex min-h-8 items-stretch gap-action">
            <x-ui.text size="sm">EN</x-ui.text>
            <x-ui.separator orientation="vertical" />
            <x-ui.text size="sm">ID</x-ui.text>
        </div>
    </div>
</section>
