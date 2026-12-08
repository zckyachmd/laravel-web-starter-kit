@props(['account'])

@if ($account['preview'] ?? false)
    @foreach (['account', 'security'] as $kind)
        <dialog id="workspace-preview-{{ $kind }}" class="app-shell-dialog app-shell-account-dialog"
            aria-labelledby="workspace-preview-{{ $kind }}-title">
            <x-ui.heading :id="'workspace-preview-'.$kind.'-title'" level="2" size="subsection">{{ __('ui.shell.'.$kind) }}</x-ui.heading>
            <x-ui.text tone="muted">{{ $kind === 'account' ? $account['name'].' · '.$account['description'] : __('workspace-preview.shell.security') }}</x-ui.text>
            <form method="dialog" class="app-shell-account-dialog__actions">
                <x-ui.button type="submit" variant="secondary" autofocus>{{ __('ui.shell.close') }}</x-ui.button>
            </form>
        </dialog>
    @endforeach
@endif

@if (($account['preview'] ?? false) || ($account['logout'] ?? null))
    <dialog id="workspace-sign-out" class="app-shell-dialog app-shell-account-dialog"
        aria-labelledby="workspace-sign-out-title" aria-describedby="workspace-sign-out-note">
        <x-ui.heading id="workspace-sign-out-title" level="2" size="subsection">{{ __('ui.shell.sign_out_title') }}</x-ui.heading>
        <x-ui.text id="workspace-sign-out-note" tone="muted">{{ __(($account['preview'] ?? false) ? 'workspace-preview.shell.sign_out' : 'ui.shell.sign_out_note') }}</x-ui.text>
        <div class="app-shell-account-dialog__actions">
            <form method="dialog"><x-ui.button type="submit" variant="secondary" autofocus>{{ __('ui.shell.cancel') }}</x-ui.button></form>
            @if ($account['preview'] ?? false)
                <form method="dialog" data-preview-sign-out><x-ui.button type="submit" variant="destructive">{{ __('ui.shell.sign_out') }}</x-ui.button></form>
            @else
                <form method="post" action="{{ $account['logout'] }}">
                    @csrf
                    <x-ui.button type="submit" variant="destructive">{{ __('ui.shell.sign_out') }}</x-ui.button>
                </form>
            @endif
        </div>
    </dialog>
    @if ($account['preview'] ?? false)
        <p class="app-shell-preview-sign-out" role="status" hidden>{{ __('workspace-preview.shell.signed_out') }}</p>
    @endif
@endif
