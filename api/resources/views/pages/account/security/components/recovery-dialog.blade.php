@props(['overlay', 'codes', 'rotated'])

@if ($overlay === 'replace-recovery')
    <x-composite.dialog :title="__('account-security.recovery.replace_title')" label-id="replace-recovery-title" title-size="section" data-account-security-dialog variant="confirm"
        :return-url="route('account.security.recovery')" :prevent-backdrop-dismiss="true" aria-describedby="replace-recovery-description">
        <x-ui.text id="replace-recovery-description" tone="muted">{{ __('account-security.recovery.replace_warning') }}</x-ui.text>

        <x-pages::account.security.components.confirmation-feedback />

        <x-slot:footer>
            <x-ui.button :href="route('account.security.recovery')" variant="outline" size="lg" :data-overlay-initial="$errors->has('confirmed') ? null : 'cancel'">{{ __('account.profile.cancel') }}</x-ui.button>
            <form method="post" action="{{ route('account.security.recovery.replace') }}">
                @csrf
                <input type="hidden" name="confirmed" value="1">
                <x-ui.button type="submit" variant="destructive" size="lg">{{ __('account-security.recovery.replace_action') }}</x-ui.button>
            </form>
        </x-slot:footer>
    </x-composite.dialog>
@else
    <x-composite.dialog :title="__('account-security.recovery.title')" label-id="show-recovery-title" title-size="section" size="lg" data-account-security-dialog data-account-recovery-dialog
        :return-url="route('account.security')" :prevent-backdrop-dismiss="true" aria-describedby="show-recovery-description">
        <x-ui.text id="show-recovery-description" tone="muted">{{ __('account-security.recovery.description') }}</x-ui.text>
        @if ($rotated)
            <x-ui.alert variant="success">{{ __('account-security.recovery.replaced') }}</x-ui.alert>
        @endif

        @if ($codes === null)
            <div class="grid gap-field rounded-control border border-border p-group">
                <x-ui.heading level="3" size="label">{{ __('account-security.recovery.hidden_title') }}</x-ui.heading>
                <x-ui.text tone="muted" size="sm">{{ __('account-security.recovery.hidden_description') }}</x-ui.text>
            </div>
        @else
            <x-pages::account.security.components.recovery-list :$codes />
        @endif

        <x-slot:footer>
            @if ($codes === null)
                <x-ui.button :href="route('account.security')" variant="outline" size="lg">{{ __('ui.close_overlay') }}</x-ui.button>
                <form method="post" action="{{ route('account.security.recovery.reveal') }}">
                    @csrf
                    <x-ui.button type="submit" size="lg" data-overlay-initial>{{ __('account-security.recovery.reveal') }}</x-ui.button>
                </form>
            @else
                <x-ui.button :href="route('account.security.recovery.confirm')" variant="ghost" size="lg">{{ __('account-security.recovery.replace_action') }}</x-ui.button>
                <x-ui.button :href="route('account.security')" variant="outline" size="lg">{{ __('ui.close_overlay') }}</x-ui.button>
            @endif
        </x-slot:footer>
    </x-composite.dialog>
@endif
