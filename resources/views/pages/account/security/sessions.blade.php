<x-pages::account.components.layout tab="security" :show-navigation="false" :content-title="__('account.sessions.title')" :page-assets="['resources/css/pages/account/authenticator.css']">
    <div class="mx-auto grid w-full max-w-[61.75rem] gap-group" data-account-device-sessions>
        <x-ui.button :href="route('account.security')" variant="ghost" leading-icon="chevron-left" class="justify-self-start">
            {{ __('account.sessions.back') }}
        </x-ui.button>

        @if (session('account_sessions_updated'))
            <x-ui.alert variant="success">{{ __('account.sessions.updated') }}</x-ui.alert>
        @endif

        <header class="grid gap-field">
            <x-ui.heading id="device-sessions-title" level="1" size="display">{{ __('account.sessions.title') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('account.sessions.description') }}</x-ui.text>
        </header>

        <x-composite.card aria-labelledby="device-sessions-title">
            @if (! $hasOthers)
                <x-ui.text tone="muted" size="sm">{{ __('account.sessions.no_others') }}</x-ui.text>
            @endif

            @if ($sessions->isNotEmpty())
                <ul class="grid">
                    @foreach ($sessions as $device)
                        <li class="flex flex-wrap items-center justify-between gap-action border-b border-border py-action last:border-b-0">
                            <div class="account-security-feature">
                                <span class="account-security-feature__icon"><x-ui.icon name="monitor" /></span>
                                <div class="grid min-w-0 gap-field">
                                    <x-ui.heading level="2" size="label">{{ $device['device'] }}</x-ui.heading>
                                    <x-ui.text tone="muted" size="sm">
                                        {{ $device['current'] ? __('account.sessions.current_status') : __('account.sessions.last_active', ['time' => $device['active_at']]) }}
                                    </x-ui.text>
                                </div>
                            </div>
                            @if ($device['current'])
                                <x-ui.badge variant="success">{{ __('account.sessions.current') }}</x-ui.badge>
                            @else
                                <x-ui.button :href="route('account.security.sessions.confirm', ['session' => $device['reference']])"
                                    :aria-label="__('account.sessions.end_named', ['device' => $device['device']])" variant="outline" size="lg">
                                    {{ __('account.sessions.end_one') }}
                                </x-ui.button>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($sessions->hasPages())
                    <nav class="flex flex-wrap justify-end gap-action" aria-label="{{ __('account.sessions.pagination') }}">
                        @if ($sessions->previousPageUrl())
                            <x-ui.button :href="$sessions->previousPageUrl()" variant="outline">{{ __('account.sessions.previous') }}</x-ui.button>
                        @endif
                        @if ($sessions->nextPageUrl())
                            <x-ui.button :href="$sessions->nextPageUrl()" variant="outline">{{ __('account.sessions.next') }}</x-ui.button>
                        @endif
                    </nav>
                @endif
            @endif
            @if ($hasOthers)
                <footer class="flex flex-wrap items-center justify-between gap-action border-t border-border pt-group">
                    <x-ui.text tone="muted" size="sm">{{ __('account.sessions.preserve_current') }}</x-ui.text>
                    <x-ui.button :href="route('account.security.sessions.confirm', ['scope' => 'others'])" variant="outline" size="lg">
                        {{ __('account.sessions.end_others') }}
                    </x-ui.button>
                </footer>
            @endif
        </x-composite.card>
        <x-ui.text tone="muted" size="sm">{{ __('account.sessions.device_hint') }}</x-ui.text>

        @if ($confirming)
            <x-composite.dialog :title="__('account.sessions.confirm_title')" label-id="confirm-device-session-title" title-size="section" variant="confirm"
                data-account-security-dialog :return-url="route('account.security.sessions')" :prevent-backdrop-dismiss="true"
                aria-describedby="confirm-device-session-description">
                <x-ui.text id="confirm-device-session-description" tone="muted">
                    {{ __($target === null ? 'account.sessions.confirm_others' : 'account.sessions.confirm_one') }}
                </x-ui.text>

                <x-slot:footer>
                    <x-ui.button :href="route('account.security.sessions')" variant="outline" size="lg" data-overlay-initial>{{ __('account.profile.cancel') }}</x-ui.button>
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
                            {{ __($target === null ? 'account.sessions.end_others' : 'account.sessions.end_one') }}
                        </x-ui.button>
                    </form>
                </x-slot:footer>
            </x-composite.dialog>
        @endif
    </div>
</x-pages::account.components.layout>
