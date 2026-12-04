<section aria-labelledby="state-examples" class="grid gap-group">
    <div class="grid gap-field">
        <x-ui.heading id="state-examples" level="2" size="section">{{ __('design-system.catalog.feedback_title') }}</x-ui.heading>
        <x-ui.text tone="muted">{{ __('design-system.catalog.feedback_intro') }}</x-ui.text>
    </div>
    <div class="grid gap-group lg:grid-cols-3">
        @foreach (['empty', 'error', 'forbidden'] as $variant)
            <x-composite.state :variant="$variant" presentation="plain" :level="3" :title="__('design-system.catalog.state_'.$variant)">
                <x-ui.text size="sm" tone="muted">{{ __('design-system.catalog.state_'.$variant.'_hint') }}</x-ui.text>
            </x-composite.state>
        @endforeach
    </div>
    <section id="toast-examples" aria-labelledby="toast-heading" class="grid gap-field">
        <x-ui.heading id="toast-heading" level="3" size="subsection">Toast</x-ui.heading>
        <x-ui.text size="sm" tone="muted">{{ __('design-system.catalog.toast_intro') }}</x-ui.text>
        @php
            $stackExamples = [
                6 => ['variant' => 'success', 'icon' => 'check', 'duration' => 0],
                7 => ['variant' => 'info', 'icon' => 'info', 'duration' => 0],
                8 => ['variant' => 'warning', 'icon' => 'info', 'duration' => 0],
                4 => ['variant' => 'default', 'icon' => 'clock', 'duration' => 0],
                5 => ['variant' => 'info', 'icon' => 'info', 'duration' => 0],
                1 => ['variant' => 'success', 'icon' => 'check', 'duration' => 8000],
                2 => ['variant' => 'warning', 'icon' => 'info', 'duration' => 0],
                3 => ['variant' => 'info', 'icon' => 'info', 'duration' => 0],
            ];
            $toastExamples = [
                'top-start' => ['variant' => 'success', 'icon' => 'check', 'duration' => 5000, 'dismissible' => false],
                'top-end' => ['variant' => 'info', 'icon' => 'info', 'duration' => 0, 'dismissible' => true],
                'bottom-start' => ['variant' => 'warning', 'icon' => 'info', 'dismissible' => true],
                'bottom-end' => ['variant' => 'danger', 'icon' => 'x', 'duration' => 0, 'dismissible' => true],
            ];
        @endphp
        <div class="ds-toast-preview-stack">
            <div class="min-w-0">
                <x-ui.text size="sm" strong>{{ __('design-system.catalog.toast_stack_heading') }}</x-ui.text>
                <x-ui.text size="xs" tone="muted">{{ __('design-system.catalog.toast_stack_hint') }}</x-ui.text>
            </div>
            <div>
                <x-ui.button id="toast-example-stack" variant="secondary" leading-icon="plus" :href="route('dev.design-system', $query + ['toast_preview' => 'stack']).'#toast-examples'" data-toast-demo-stack>
                    {{ __('design-system.catalog.toast_stack_demo') }}
                </x-ui.button>
            </div>
        </div>
        @foreach ($stackExamples as $index => $example)
            <x-composite.toast
                :id="'toast-preview-stack-'.$index"
                position="bottom-end"
                :variant="$example['variant']"
                :duration="$example['duration']"
                :progress="$example['duration'] > 0"
                :icon="$example['icon']"
                :title="__('design-system.catalog.toast_stack_title_'.$index)"
                data-toast-stack-sample
                data-toast-return="toast-example-stack"
                :hidden="$toastPreview !== 'stack'"
            >
                {{ __('design-system.catalog.toast_stack_message_'.$index) }}
            </x-composite.toast>
        @endforeach
        <div class="grid gap-field sm:grid-cols-2">
            @foreach ($toastExamples as $position => $example)
                @php($opener = $position === 'bottom-end' ? 'toast-example-trigger' : 'toast-example-'.$position)
                <div class="grid content-start gap-field">
                    <div>
                        <x-ui.button :id="$opener" variant="outline" :href="route('dev.design-system', $query + ['toast_preview' => $position]).'#toast-examples'" :data-toast-demo="'toast-preview-'.$position">
                            {{ __('design-system.catalog.toast_'.$position) }}
                        </x-ui.button>
                    </div>
                    <x-ui.text size="xs" tone="muted">{{ __('design-system.catalog.toast_hint_'.$position) }}</x-ui.text>
                </div>
                <x-composite.toast
                    :id="'toast-preview-'.$position"
                    :position="$position"
                    :variant="$example['variant']"
                    :duration="$example['duration'] ?? null"
                    :progress="$position === 'top-start'"
                    :dismissible="$example['dismissible']"
                    :icon="$example['icon']"
                    :title="__('design-system.catalog.toast_title_'.$position)"
                    :data-toast-return="$opener"
                    :hidden="$toastPreview !== $position"
                >
                    {{ __('design-system.catalog.toast_message_'.$position) }}
                    @if ($position === 'top-end')
                        <x-slot:action>
                            <x-ui.button type="button" size="sm" variant="outline" data-toast-action data-toast-dismiss-on-action hidden>{{ __('design-system.catalog.toast_use_action') }}</x-ui.button>
                        </x-slot:action>
                    @endif
                </x-composite.toast>
            @endforeach
        </div>
        <p class="ui-text ui-text--sm" role="status" data-toast-demo-result data-action-result="{{ __('design-system.catalog.toast_action_result') }}" hidden></p>
    </section>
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
