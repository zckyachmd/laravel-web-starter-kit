<section aria-labelledby="card-examples-heading" class="grid gap-field">
    <x-ui.heading id="card-examples-heading" level="2" size="section">{{ __('design-system.cards.card_examples') }}</x-ui.heading>
    <div class="grid items-start gap-group sm:grid-cols-2">
        <x-composite.card :title="__('design-system.cards.card_workspace')" :level="3">
            <x-ui.text tone="muted">{{ __('workspace-preview.listings.fixture_description') }}</x-ui.text>
            <x-ui.badge variant="success" class="w-fit">{{ __('workspace-preview.listings.active') }}</x-ui.badge>
        </x-composite.card>
        <x-composite.card :title="__('design-system.cards.collapsible_card_workspace')" collapsible open>
            <dl class="grid gap-field">
                <div><dt class="ui-label">{{ __('workspace-preview.listings.name') }}</dt><dd>Design Ops</dd></div>
                <div><dt class="ui-label">{{ __('workspace-preview.listings.status') }}</dt><dd><x-ui.badge variant="success">{{ __('workspace-preview.listings.active') }}</x-ui.badge></dd></div>
            </dl>
        </x-composite.card>
    </div>
</section>

@include('pages.design-system.components.component-state-examples')

<x-composite.card :title="__('design-system.overlays.overlay_examples')" id="overlay-examples">
    <div class="flex flex-wrap gap-field">
        @foreach (['sm', 'md', 'lg', '2lg', 'fullscreen'] as $size)
            <x-ui.button :href="route('dev.design-system', $query + ['overlay' => 'modal', 'overlay_size' => $size]).'#overlay-examples'" :id="'overlay-modal-'.$size" data-preview-overlay="modal" :data-preview-size="$size" aria-haspopup="dialog" variant="outline">
                {{ __('design-system.overlays.overlay_modal') }} · {{ $size }}
            </x-ui.button>
        @endforeach
        <x-ui.button :href="route('dev.design-system', $query + ['overlay' => 'drawer']).'#overlay-examples'" id="overlay-drawer" data-preview-overlay="drawer" aria-haspopup="dialog" variant="outline">
            {{ __('design-system.overlays.overlay_drawer') }}
        </x-ui.button>
        <x-ui.button :href="route('dev.design-system', $query + ['overlay' => 'confirm']).'#overlay-examples'" id="overlay-confirm" data-preview-overlay="confirm" aria-haspopup="dialog" variant="outline">
            {{ __('design-system.overlays.overlay_confirm') }}
        </x-ui.button>
    </div>
    @foreach (['modal', 'drawer', 'confirm'] as $previewVariant)
        @if ($overlay !== $previewVariant)
            <template id="preview-overlay-{{ $previewVariant }}">
        @endif
        @php($overlayReturnUrl = route('dev.design-system', $query).'#overlay-'.$previewVariant.($previewVariant === 'modal' ? '-'.$overlaySize : ''))
        <x-composite.dialog :title="__('design-system.overlays.overlay_'.$previewVariant.'_title')" :variant="$previewVariant" :size="$overlaySize" :level="3" :label-id="$overlay === $previewVariant ? 'overlay-example-title' : 'overlay-example-'.$previewVariant" :return-url="$overlayReturnUrl" :prevent-backdrop-dismiss="$previewVariant === 'confirm'" :aria-describedby="$previewVariant === 'confirm' ? 'preview-confirm-description' : null">
            @if ($previewVariant === 'modal')
                <x-ui.text tone="muted">{{ __('workspace-preview.listings.session_only') }}</x-ui.text>
                <form method="post" action="{{ route('dev.design-system.listing-action', $query) }}" class="ds-edit-form" id="overlay-name-form">
                    @csrf
                    <input type="hidden" name="intent" value="save">
                    <input type="hidden" name="id" value="1">
                    <input type="hidden" name="preview_overlay_size" value="{{ $overlaySize }}">
                    @php($overlayError = $overlay === 'modal' ? $errors->previewOverlay->first('name') : '')
                    <div class="grid gap-field">
                        <x-ui.label for="overlay-workspace-name" required>{{ __('workspace-preview.listings.name') }}</x-ui.label>
                        <x-ui.input id="overlay-workspace-name" name="name" :value="$overlay === 'modal' ? old('name', 'Design Ops') : 'Design Ops'" maxlength="80" :error="$overlayError" required data-overlay-initial />
                        @if ($overlayError)
                            <x-ui.field-error for="overlay-workspace-name">{{ $overlayError }}</x-ui.field-error>
                        @endif
                    </div>
                </form>
                <x-slot:footer>
                    <x-ui.button :href="$overlayReturnUrl" variant="outline" data-overlay-cancel>{{ __('workspace-preview.listings.cancel') }}</x-ui.button>
                    <x-ui.button type="submit" form="overlay-name-form">{{ __('workspace-preview.listings.save') }}</x-ui.button>
                </x-slot:footer>
            @elseif ($previewVariant === 'drawer')
                <dl class="grid gap-group">
                    <div><dt class="ui-label">{{ __('workspace-preview.listings.name') }}</dt><dd>Design Ops</dd></div>
                    <div><dt class="ui-label">{{ __('workspace-preview.listings.status') }}</dt><dd><x-ui.badge variant="success">{{ __('workspace-preview.listings.active') }}</x-ui.badge></dd></div>
                    <div><dt class="ui-label">{{ __('workspace-preview.listings.updated') }}</dt><dd><time datetime="2026-11-01">2026-11-01</time></dd></div>
                    <div><dt class="ui-label">{{ __('workspace-preview.listings.description') }}</dt><dd>{{ __('workspace-preview.listings.fixture_description') }}</dd></div>
                </dl>
                <x-slot:footer>
                    <x-ui.button :href="$overlayReturnUrl" variant="outline" data-overlay-initial data-overlay-cancel>{{ __('workspace-preview.listings.back') }}</x-ui.button>
                    <x-ui.button :href="route('dev.design-system', $query + ['mode' => 'edit', 'row' => 1]).'#listing-preview'">{{ __('workspace-preview.listings.edit') }}</x-ui.button>
                </x-slot:footer>
            @else
                <x-ui.text id="preview-confirm-description">{{ __('workspace-preview.listings.confirm_copy', ['name' => 'Design Ops']) }}</x-ui.text>
                <form method="post" action="{{ route('dev.design-system.listing-action', $query) }}" id="overlay-delete-form">
                    @csrf
                    <input type="hidden" name="intent" value="delete">
                    <input type="hidden" name="id" value="1">
                </form>
                <x-slot:footer>
                    <x-ui.button :href="$overlayReturnUrl" variant="outline" data-overlay-cancel data-overlay-initial>{{ __('workspace-preview.listings.cancel') }}</x-ui.button>
                    <x-ui.button type="submit" form="overlay-delete-form" variant="destructive">{{ __('workspace-preview.listings.delete') }}</x-ui.button>
                </x-slot:footer>
            @endif
        </x-composite.dialog>
        @if ($overlay !== $previewVariant)
            </template>
        @endif
    @endforeach
</x-composite.card>
