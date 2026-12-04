@php
    $previewAnchors = [
        'ui' => [
            'alert' => 'feedback-examples', 'avatar' => 'feedback-examples', 'badge' => 'feedback-examples',
            'button' => 'button-icon-examples', 'button-group' => 'button-icon-examples',
            'checkbox' => 'selection-examples', 'file-input' => 'example-file', 'field-error' => 'example-email-error',
            'heading' => 'locale-heading', 'date-picker' => 'date-input-heading', 'time-input' => 'date-input-heading',
            'timezone-select' => 'date-input-heading', 'tooltip' => 'tooltip-example-heading',
            'icon' => 'icon-catalog-heading', 'icon-button' => 'button-icon-examples', 'input' => 'example-name',
            'label' => 'example-name', 'password-input' => 'example-password', 'radio' => 'selection-examples',
            'select' => 'searchable-select-heading', 'separator' => 'separator-examples',
            'skeleton' => 'feedback-examples', 'spinner' => 'feedback-examples', 'switch' => 'example-switch',
            'text' => 'locale-heading', 'textarea' => 'example-notes',
        ],
        'composite' => [
            'card' => 'card-examples-heading', 'dialog' => 'overlay-examples', 'state' => 'state-examples',
            'toast' => 'toast-examples', 'tables.table' => 'listing-preview',
            'tables.action-menu' => 'listing-preview', 'tables.sort-header' => 'listing-preview',
        ],
    ];
    $entryId = static fn ($namespace, $name) => 'catalog-'.$namespace.'-'.str_replace('.', '-', $name);
@endphp
@if ($catalogIndexOnly)
    <nav id="catalog-index" aria-label="{{ __('design-system.catalog.index') }}" class="ds-catalog-index grid gap-field">
        @foreach ($catalog as $namespace => $contracts)
            <details>
                <summary class="ui-disclosure-label">{{ __('design-system.catalog.'.$namespace) }} ({{ count($contracts) }})</summary>
                <ul class="flex flex-wrap gap-x-3 gap-y-2 py-2">
                    @foreach ($contracts as $name => $contract)
                        <li><a href="#{{ $entryId($namespace, $name) }}" class="ds-text-link ds-catalog-key">{{ $name }}</a></li>
                    @endforeach
                </ul>
            </details>
        @endforeach
    </nav>
@else
    <section aria-labelledby="catalog-reference-heading" class="grid min-w-0 gap-group">
        <div class="grid gap-field">
            <x-ui.heading id="catalog-reference-heading" level="2" size="title">{{ __('design-system.catalog.reference') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('design-system.catalog.reference_intro') }}</x-ui.text>
            <a href="#catalog-index" class="ds-text-link">{{ __('design-system.catalog.back_to_index') }}</a>
        </div>
        @foreach ($catalog as $namespace => $contracts)
            <div class="grid min-w-0 gap-field">
                <x-ui.heading level="3" size="subsection">{{ __('design-system.catalog.'.$namespace) }}</x-ui.heading>
                <div class="grid min-w-0 items-start gap-field lg:grid-cols-2">
                    @foreach ($contracts as $name => $contract)
                        <details id="{{ $entryId($namespace, $name) }}" class="ds-catalog-entry" data-catalog-entry>
                            <summary class="ui-disclosure-label"><code class="ds-catalog-key">x-{{ $namespace }}.{{ $name }}</code></summary>
                            <div class="grid min-w-0 gap-group pt-3">
                                <x-ui.text size="sm" lang="en">{{ $contract['purpose'] }}</x-ui.text>
                                @isset($previewAnchors[$namespace][$name])
                                    <a href="#{{ $previewAnchors[$namespace][$name] }}" class="ds-text-link">{{ __('design-system.catalog.preview') }}</a>
                                @endisset
                                <div class="grid min-w-0 gap-field">
                                    <div class="flex flex-wrap items-center justify-between gap-field">
                                        <x-ui.text size="sm" strong>Blade</x-ui.text>
                                        <x-ui.button type="button" size="sm" variant="outline" data-catalog-copy hidden>{{ __('design-system.catalog.copy') }}</x-ui.button>
                                    </div>
                                    <pre class="ds-catalog-code"><code data-catalog-snippet>{{ $contract['example'] }}</code></pre>
                                    <span role="status" class="text-muted-foreground" data-catalog-copy-status hidden data-copied="{{ __('design-system.catalog.copied') }}" data-select-manually="{{ __('design-system.catalog.copy_manually') }}"></span>
                                </div>
                                <dl class="grid min-w-0 gap-field">
                                    <div><dt class="ui-label">{{ __('design-system.catalog.props') }}</dt><dd class="ds-catalog-key">
                                        @forelse ($contract['props'] as $prop => $definition)
                                            <div>
                                                <code>{{ $prop }}</code>@if (isset($definition['values'])): <code>{{ implode(' · ', $definition['values']) }}</code>@endif
                                                @if (array_key_exists('default', $definition))
                                                    <span class="text-muted-foreground"> · {{ __('design-system.catalog.default') }}: <code>{{ json_encode($definition['default'], JSON_UNESCAPED_SLASHES) }}</code></span>
                                                @endif
                                            </div>
                                        @empty
                                            <span>—</span>
                                        @endforelse
                                    </dd></div>
                                    <div><dt class="ui-label">{{ __('design-system.catalog.slots') }}</dt><dd class="ds-catalog-key">
                                        @forelse ($contract['slots'] as $slotName => $purpose)
                                            <div><code>{{ $slotName }}</code>: <span lang="en">{{ $purpose }}</span></div>
                                        @empty
                                            <span>—</span>
                                        @endforelse
                                    </dd></div>
                                    <div><dt class="ui-label">{{ __('design-system.catalog.states') }}</dt><dd><code class="ds-catalog-key">{{ implode(' · ', $contract['states']) ?: '—' }}</code></dd></div>
                                    <div><dt class="ui-label">{{ __('design-system.catalog.usage') }}</dt><dd lang="en">{{ $contract['use_when'] }} {{ $contract['avoid_when'] }}</dd></div>
                                </dl>
                            </div>
                        </details>
                    @endforeach
                </div>
            </div>
        @endforeach
    </section>
@endif
