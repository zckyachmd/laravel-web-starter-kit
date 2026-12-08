@php
    $sessionsPilot = request()->routeIs('account.security.sessions.pilot');
    $pageAssets = ['resources/css/pages/account/authenticator.css'];

    if ($sessionsPilot) {
        $pageAssets[] = 'resources/js/react-users-pilot.js';
    }
@endphp

<x-pages::account.components.layout tab="security" :show-navigation="false" :content-title="__('account-security.sessions.title')" :page-assets="$pageAssets">
    <div class="mx-auto grid w-full max-w-[61.75rem] gap-group" data-account-device-sessions>
        <x-ui.button :href="route('account.security')" variant="back">
            {{ __('account-security.sessions.back') }}
        </x-ui.button>

        @php($removed = session('account_sessions_removed'))
        @if (is_int($removed))
            <x-composite.toast density="compact" :variant="$removed ? 'success' : 'info'" :icon="$removed ? 'circle-check' : 'info'"
                position="bottom-right" :duration="5000" :title="$removed
                    ? trans_choice('account-security.sessions.removed_count', $removed)
                    : __('account-security.sessions.unchanged')" />
        @endif

        <header class="grid gap-field">
            <x-ui.heading id="device-sessions-title" level="1" size="display">{{ __('account-security.sessions.title') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('account-security.sessions.description') }}</x-ui.text>
        </header>

        <x-composite.card class="account-session-current" aria-labelledby="current-device-title">
            <span class="account-security-feature__icon"><x-ui.icon name="monitor" /></span>
            <div class="grid min-w-0 gap-field">
                <x-ui.heading id="current-device-title" level="2" size="label">{{ $currentDevice }}</x-ui.heading>
                <x-ui.text tone="muted" size="sm">{{ __('account-security.sessions.preserve_current') }}</x-ui.text>
            </div>
            <x-ui.badge variant="success">{{ __('account-security.sessions.current') }}</x-ui.badge>
        </x-composite.card>

        <x-composite.card aria-labelledby="other-devices-title">
            <header class="account-session-header">
                <x-ui.heading id="other-devices-title" level="2" size="subsection">{{ __('account-security.sessions.others_title') }}</x-ui.heading>
                @if ($hasOthers)
                    <x-ui.button :href="route('account.security.sessions.confirm', ['scope' => 'others'])" variant="outline" size="lg">
                        {{ __('account-security.sessions.end_others') }}
                    </x-ui.button>
                @endif
            </header>
            @if ($sessionsPilot)
                <div id="device-sessions-list-fallback" class="contents">
            @endif
            @if ($sessions->isNotEmpty())
                <ul class="account-session-list" role="list">
                    @foreach ($sessions as $device)
                        <li class="account-session-row">
                            <span class="account-security-feature__icon"><x-ui.icon name="monitor" size="sm" /></span>
                            <div class="grid min-w-0 gap-field">
                                <x-ui.heading level="3" size="label">{{ $device['device'] }}</x-ui.heading>
                                <x-ui.text tone="muted" size="sm">{{ __('account-security.sessions.last_active', ['time' => $device['active_at']]) }}</x-ui.text>
                            </div>
                            <x-ui.button :href="route('account.security.sessions.confirm', ['session' => $device['reference']])"
                                :aria-label="__('account-security.sessions.end_named', ['device' => $device['device']])" variant="ghost" size="lg">
                                {{ __('account-security.sessions.end_one') }}
                            </x-ui.button>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-ui.text tone="muted" size="sm">{{ __('account-security.sessions.no_others') }}</x-ui.text>
            @endif

            @if ($sessionsPilot)
                </div>
                <div id="device-sessions-list-pilot" hidden></div>
            @endif

            @if ($sessions->hasPages() || $sessions->previousPageUrl())
                <nav class="flex flex-wrap justify-end gap-action" aria-label="{{ __('account-security.sessions.pagination') }}">
                    @if ($sessions->previousPageUrl())
                        <x-ui.button :href="$sessions->previousPageUrl()" variant="outline">{{ __('account-security.sessions.previous') }}</x-ui.button>
                    @endif
                    @if ($sessions->nextPageUrl())
                        <x-ui.button :href="$sessions->nextPageUrl()" variant="outline">{{ __('account-security.sessions.next') }}</x-ui.button>
                    @endif
                </nav>
            @endif
        </x-composite.card>
        <x-ui.text tone="muted" size="sm">{{ __('account-security.sessions.device_hint') }}</x-ui.text>

        @if ($confirming)
            <x-composite.dialog :title="__('account-security.sessions.confirm_title')" label-id="confirm-device-session-title" title-size="section" variant="confirm"
                data-account-security-dialog :return-url="route('account.security.sessions')" :prevent-backdrop-dismiss="true"
                aria-describedby="confirm-device-session-description">
                <x-ui.text id="confirm-device-session-description" tone="muted">
                    {{ __($target === null ? 'account-security.sessions.confirm_others' : 'account-security.sessions.confirm_one') }}
                </x-ui.text>

                <x-pages::account.security.components.confirmation-feedback />

                <x-slot:footer>
                    <x-ui.button :href="route('account.security.sessions')" variant="outline" size="lg" :data-overlay-initial="$errors->has('confirmed') ? null : 'cancel'">{{ __('account.profile.cancel') }}</x-ui.button>
                    <form method="post" action="{{ route('account.security.sessions.destroy') }}">
                        @csrf
                        @method('DELETE')
                        @if ($target !== null)
                            <input type="hidden" name="session_reference" value="{{ $target }}">
                        @else
                            <input type="hidden" name="scope" value="others">
                        @endif
                        <input type="hidden" name="confirmed" value="1">
                        <x-ui.button type="submit" variant="destructive" size="lg">
                            {{ __($target === null ? 'account-security.sessions.end_others' : 'account-security.sessions.end_one') }}
                        </x-ui.button>
                    </form>
                </x-slot:footer>
            </x-composite.dialog>
        @endif
    </div>
</x-pages::account.components.layout>
