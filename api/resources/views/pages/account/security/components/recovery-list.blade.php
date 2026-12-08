@props(['codes'])

<section class="grid min-w-0 gap-group" data-recovery-list>
    @if ($codes)
        <ul class="account-recovery-values" data-recovery-values aria-label="{{ __('account-security.recovery.title') }}">
            @foreach ($codes as $code)
                <li><code class="block break-all text-sm">{{ $code }}</code></li>
            @endforeach
        </ul>
        <div class="account-recovery-actions">
            <x-ui.button type="button" variant="outline" size="lg" data-recovery-copy hidden>{{ __('account-security.recovery.copy') }}</x-ui.button>
            <x-ui.button type="button" variant="outline" size="lg" data-recovery-download hidden>{{ __('account-security.recovery.download') }}</x-ui.button>
        </div>
        <x-ui.text size="sm" tone="muted" role="status" data-recovery-status hidden>{{ __('account-security.recovery.reveal_cleared') }}</x-ui.text>
        <x-composite.toast density="compact" variant="success" icon="check" position="bottom-right" :duration="5000" data-recovery-copied hidden :title="__('account-security.recovery.copied')" />
        <x-composite.toast density="compact" variant="danger" icon="info" position="bottom-right" :duration="5000" data-recovery-copy-failed hidden>{{ __('account-security.recovery.copy_failed') }}</x-composite.toast>
        <x-composite.toast density="compact" variant="info" icon="info" position="bottom-right" :duration="5000" data-recovery-download-started hidden>{{ __('account-security.recovery.download_started') }}</x-composite.toast>
    @else
        <x-ui.text tone="muted">{{ __('account-security.recovery.empty_codes') }}</x-ui.text>
    @endif
</section>
