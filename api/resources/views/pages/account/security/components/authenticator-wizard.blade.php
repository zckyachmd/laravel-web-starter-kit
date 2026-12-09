@props(['wizard'])

@php
    $step = $wizard['step'];
    $number = match ($step) { 'code' => 2, 'recovery' => 3, default => 1 };
    $part = match ($step) { 'code' => 'verify_title', 'recovery' => 'save_title', default => 'connect_title' };
    $setupUrl = fn (string $mode) => route('account.security.totp.setup', ['step' => $mode]);
@endphp

<x-composite.dialog :title="__('account-security.authenticator.'.$part)" label-id="account-authenticator-title" title-size="section"
    size="lg" :return-url="route('account.security')" :prevent-backdrop-dismiss="true"
    aria-describedby="account-authenticator-step" data-account-security-dialog data-authenticator-stage="{{ $step }}">
    <x-slot:afterTitle>
        <p class="sr-only" id="account-authenticator-step">{{ __('account-security.authenticator.step', ['number' => $number]) }}</p>
        <ol class="account-authenticator-steps" role="list">
            @foreach (['scan', 'verify', 'save'] as $stage)
                <li @if ($loop->iteration === $number) aria-current="step" @elseif ($loop->iteration < $number) data-step-complete @endif>
                    {{ __('account-security.authenticator.progress.'.$stage) }}
                    @if ($loop->iteration < $number)
                        <span class="sr-only">({{ __('account-security.authenticator.progress.done') }})</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </x-slot:afterTitle>

    @if ($step === 'app')
        <x-ui.text class="account-authenticator-intro">{{ __('account-security.authenticator.scan_instruction') }}</x-ui.text>
        <figure class="account-authenticator-scan" data-recovery-list>
            <div id="account-authenticator-qr" class="auth-factor-qr account-authenticator-scan__code" role="img" aria-label="{{ __('account-security.authenticator.qr_label') }}" data-authenticator-sensitive>
                {!! $wizard['qr'] !!}
            </div>
            <x-ui.button type="button" variant="ghost" size="md" aria-controls="account-authenticator-qr"
                aria-pressed="false" data-authenticator-zoom hidden>{{ __('account-security.authenticator.enlarge_qr') }}</x-ui.button>
            <figcaption class="account-authenticator-key">
                <x-ui.text size="sm" tone="muted">{{ __('account-security.authenticator.same_device') }}</x-ui.text>
                <div data-recovery-values data-authenticator-sensitive>
                    <code class="break-all">{{ $wizard['secret'] }}</code>
                    <x-ui.button type="button" variant="secondary" size="lg" data-recovery-copy
                        hidden><span class="sr-only">. {{ __('account-security.authenticator.copy_key') }}</span></x-ui.button>
                </div>
                <x-ui.text size="sm" tone="muted" role="status" data-recovery-status hidden>{{ __('account-security.recovery.reveal_cleared') }}</x-ui.text>
            </figcaption>
            <x-composite.toast density="compact" variant="success" icon="check" position="bottom-right" :duration="5000" data-recovery-copied hidden :title="__('account-security.authenticator.key_copied')" />
            <x-composite.toast density="compact" variant="danger" icon="info" position="bottom-right" :duration="5000" data-recovery-copy-failed hidden>{{ __('account-security.authenticator.key_copy_failed') }}</x-composite.toast>
        </figure>
        <details class="account-authenticator-scan__help">
            <summary>{{ __('account-security.authenticator.app_help') }}</summary>
            <ul class="account-authenticator-apps">
                @foreach ([
                    ['Passwords', 'key', __('account-security.authenticator.apple_platforms'), 'https://support.apple.com/guide/iphone/ipha6173c19f/ios'],
                    ['Google Authenticator', 'lock', __('account-security.authenticator.mobile_platforms'), 'https://support.google.com/accounts/answer/1066447'],
                    ['Microsoft Authenticator', 'shield', __('account-security.authenticator.mobile_platforms'), 'https://support.microsoft.com/authenticator/download-microsoft-authenticator'],
                ] as [$appName, $appIcon, $platforms, $appUrl])
                    <li>
                        <a class="account-authenticator-app" href="{{ $appUrl }}" target="_blank" rel="noopener noreferrer">
                            <span class="account-authenticator-app__icon"><x-ui.icon :name="$appIcon" size="sm" /></span>
                            <span><strong>{{ $appName }}</strong><small>{{ $platforms }}</small></span>
                            <x-ui.icon name="chevron-right" size="sm" />
                            <span class="sr-only">{{ __('account-security.authenticator.opens_new_tab') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </details>
    @elseif ($step === 'code')
        <x-ui.text class="account-security-code-hint">{{ __('account-security.authenticator.verify_instruction') }}</x-ui.text>
        <form class="auth-form account-security-code-form" id="verify-account-authenticator" method="post" action="{{ route('account.security.totp.verify') }}">
            @csrf
            <input type="hidden" name="setup" value="{{ $wizard['nonce'] }}">
            <x-pages::auth.components.field field="code" :live="true" error-bag="confirmTwoFactorAuthentication" inline-error-first />
        </form>
        <div class="text-center">
            <x-ui.button :href="$setupUrl('app')" variant="back">{{ __('account-security.authenticator.back_to_app') }}</x-ui.button>
        </div>
    @else
        <x-ui.text>{{ __('account-security.authenticator.save_instruction') }}</x-ui.text>
        <x-pages::account.security.components.recovery-list :codes="$wizard['codes']" />
        <form id="activate-account-authenticator" method="post" action="{{ route('account.security.totp.activate') }}" data-authenticator-activation>
            @csrf
            <input type="hidden" name="setup" value="{{ $wizard['nonce'] }}">
            <label class="account-security-acknowledgement flex min-h-11 items-center gap-action">
                <x-ui.checkbox name="stored" value="1" required
                    :aria-invalid="$errors->has('stored') ? 'true' : null"
                    :aria-describedby="$errors->has('stored') ? 'account-authenticator-stored-error' : null" />
                <span>{{ __('account-security.authenticator.stored') }}</span>
            </label>
            @error('stored')
                <x-ui.field-error for="account-authenticator-stored" role="alert">{{ $message }}</x-ui.field-error>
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
            <x-ui.button type="submit" size="lg" form="activate-account-authenticator" data-authenticator-activate>{{ __('account-security.authenticator.activate') }}</x-ui.button>
        @elseif ($step === 'code')
            <x-ui.button type="submit" size="lg" form="verify-account-authenticator">{{ __('account-security.authenticator.verify') }}</x-ui.button>
        @else
            <x-ui.button :href="$setupUrl('code')" size="lg">{{ __('account-security.authenticator.next_code') }}</x-ui.button>
        @endif
    </x-slot:footer>
</x-composite.dialog>
