@props(['codes'])

<section class="grid min-w-0 gap-group" data-recovery-list
    data-copy-success="{{ __('account.security.copied') }}" data-copy-failure="{{ __('account.security.copy_failed') }}" data-reveal-cleared="{{ __('account.security.reveal_cleared') }}">
    @if ($codes)
        <ul class="grid grid-cols-2 gap-action" data-recovery-values aria-label="{{ __('auth-factors.recovery_title') }}">
            @foreach ($codes as $code)
                <li class="rounded-control border border-border p-action"><code class="block break-all text-sm">{{ $code }}</code></li>
            @endforeach
        </ul>
        <div class="flex flex-wrap gap-action">
            <x-ui.button type="button" variant="outline" size="lg" data-recovery-copy hidden>{{ __('account.security.copy') }}</x-ui.button>
            <x-ui.button type="button" variant="outline" size="lg" data-recovery-download hidden>{{ __('account.security.download') }}</x-ui.button>
        </div>
        <p class="text-sm text-muted-foreground" role="status" data-recovery-status hidden></p>
    @else
        <x-ui.text tone="muted">{{ __('account.security.empty_codes') }}</x-ui.text>
    @endif
</section>
