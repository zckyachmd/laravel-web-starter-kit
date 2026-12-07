@props(['wizard'])

@php
    $step = $wizard['step'];
    $number = match ($step) { 'code' => 2, 'recovery' => 3, default => 1 };
    $part = match ($step) { 'code' => 'verify_title', 'recovery' => 'save_title', default => 'connect_title' };
    $setupUrl = fn (string $mode) => route('account.security.totp.setup', ['step' => $mode]);
@endphp

<x-composite.dialog :title="__('account.authenticator.'.$part)" label-id="account-authenticator-title" title-size="section"
    :size="$step === 'code' ? 'md' : 'lg'" :return-url="route('account.security')" :prevent-backdrop-dismiss="true"
    aria-describedby="account-authenticator-step" data-account-security-dialog data-authenticator-stage="{{ $step }}">
    <x-slot:eyebrow>
        <x-ui.text size="sm" tone="muted" class="account-security-eyebrow" id="account-authenticator-step">{{ __('account.authenticator.step', ['number' => $number]) }}</x-ui.text>
    </x-slot:eyebrow>

    @if ($step === 'app' || $step === 'large')
        <div class="account-authenticator-scan">
            <div class="account-authenticator-scan__guide">
                <x-ui.text>{{ __('account.authenticator.scan_instruction') }}</x-ui.text>
                @if ($step === 'app')
                    <details class="account-authenticator-scan__help">
                        <summary>{{ __('account.authenticator.app_help') }}</summary>
                        <div class="mt-action grid gap-field">
                            <x-ui.text size="sm">{{ __('account.authenticator.apple_help') }}</x-ui.text>
                            <x-ui.text size="sm">{{ __('account.authenticator.other_help') }}</x-ui.text>
                        </div>
                    </details>
                @endif
            </div>
            <div class="auth-factor-qr account-authenticator-scan__code" role="img" aria-label="{{ __('auth-factors.qr_label') }}" data-authenticator-sensitive>
                {!! $wizard['qr'] !!}
            </div>
        </div>
        <div class="account-authenticator-alternative">
            <x-ui.text size="sm" tone="muted">{{ __('account.authenticator.same_device') }}</x-ui.text>
            <div class="account-security-inline-actions">
                <x-ui.button :href="$setupUrl('manual')" variant="outline" size="lg">{{ __('account.authenticator.use_manual') }}</x-ui.button>
                @if ($step === 'app')
                    <x-ui.button :href="$setupUrl('large')" variant="ghost" size="lg">{{ __('account.authenticator.enlarge') }}</x-ui.button>
                @else
                    <x-ui.button :href="$setupUrl('app')" variant="ghost" size="lg">{{ __('account.authenticator.show_guide') }}</x-ui.button>
                @endif
            </div>
        </div>
    @elseif ($step === 'manual')
        <x-ui.text>{{ __('account.authenticator.manual_instruction') }}</x-ui.text>
        <section class="grid gap-action" data-recovery-list data-copy-success="{{ __('account.authenticator.key_copied') }}"
            data-copy-failure="{{ __('account.authenticator.key_copy_failed') }}" data-reveal-cleared="{{ __('account.security.reveal_cleared') }}">
            <div class="rounded-control border border-border p-action" data-recovery-values data-authenticator-sensitive>
                <code class="block break-all">{{ $wizard['secret'] }}</code>
            </div>
            <div class="account-security-inline-actions">
                <x-ui.button type="button" variant="outline" size="lg" data-recovery-copy hidden>{{ __('account.authenticator.copy_key') }}</x-ui.button>
                <x-ui.button :href="$setupUrl('app')" variant="ghost" size="lg">{{ __('account.authenticator.use_qr') }}</x-ui.button>
            </div>
            <p class="text-sm text-muted-foreground" role="status" data-recovery-status hidden></p>
        </section>
    @elseif ($step === 'code')
        <x-ui.text class="account-security-code-hint">{{ __('account.authenticator.verify_instruction') }}</x-ui.text>
        <form class="auth-form account-security-code-form" id="verify-account-authenticator" method="post" action="{{ route('account.security.totp.verify') }}">
            @csrf
            <input type="hidden" name="setup" value="{{ $wizard['nonce'] }}">
            <x-pages::auth.components.field field="code" :live="true" error-bag="confirmTwoFactorAuthentication" />
        </form>
        <x-ui.button :href="$setupUrl('app')" class="justify-self-center" variant="ghost" size="lg">{{ __('account.authenticator.back_to_app') }}</x-ui.button>
    @else
        <x-ui.text>{{ __('account.authenticator.save_instruction') }}</x-ui.text>
        <x-pages::account.security.components.recovery-list :codes="$wizard['codes']" />
        <form id="activate-account-authenticator" method="post" action="{{ route('account.security.totp.activate') }}" data-authenticator-activation>
            @csrf
            <input type="hidden" name="setup" value="{{ $wizard['nonce'] }}">
            <label class="account-security-acknowledgement flex min-h-11 items-center gap-action">
                <x-ui.checkbox name="stored" value="1" required />
                <span>{{ __('account.authenticator.stored') }}</span>
            </label>
            @error('stored')
                <x-ui.text role="alert">{{ $message }}</x-ui.text>
            @enderror
        </form>
    @endif

    <x-slot:footer>
        <form method="post" action="{{ route('account.security.totp.cancel') }}">
            @csrf
            <input type="hidden" name="setup" value="{{ $wizard['nonce'] }}">
            <x-ui.button type="submit" variant="outline" size="lg">{{ __('account.profile.cancel') }}</x-ui.button>
        </form>
        @if ($step === 'recovery')
            <x-ui.button type="submit" size="lg" form="activate-account-authenticator" data-authenticator-activate>{{ __('account.authenticator.activate') }}</x-ui.button>
        @elseif ($step === 'code')
            <x-ui.button type="submit" size="lg" form="verify-account-authenticator">{{ __('account.authenticator.verify') }}</x-ui.button>
        @else
            <x-ui.button :href="$setupUrl('code')" size="lg">{{ __('account.authenticator.next_code') }}</x-ui.button>
        @endif
    </x-slot:footer>
</x-composite.dialog>
