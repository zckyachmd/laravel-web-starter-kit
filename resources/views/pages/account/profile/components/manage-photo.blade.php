@props(['account', 'avatar', 'initials'])

@php
    $confirmRemoval = $avatar && request()->boolean('confirm_remove');
    $photoError = $errors->avatar->first('photo');
@endphp

@if ($confirmRemoval)
    <x-composite.dialog :title="__('account.avatar.confirm_title')" label-id="confirm-remove-avatar" variant="confirm" size="sm"
        :return-url="route('account.avatar.edit')" :prevent-backdrop-dismiss="true" aria-describedby="confirm-remove-avatar-description">
        <x-ui.text id="confirm-remove-avatar-description" tone="muted">{{ __('account.avatar.confirm_note') }}</x-ui.text>
        <x-slot:footer>
            <x-ui.button :href="route('account.avatar.edit')" variant="outline" size="lg" data-overlay-cancel data-overlay-initial>{{ __('account.avatar.cancel') }}</x-ui.button>
            <form action="{{ route('account.avatar.destroy') }}" method="post" data-account-avatar-remove-form>
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="destructive" size="lg">{{ __('account.avatar.remove') }}</x-ui.button>
            </form>
        </x-slot:footer>
    </x-composite.dialog>
@else
    <x-composite.dialog :title="__('account.avatar.title')" label-id="manage-account-avatar" :return-url="route('account.profile.show')" :prevent-backdrop-dismiss="true" aria-describedby="manage-account-avatar-description">
        <x-ui.text id="manage-account-avatar-description" tone="muted">{{ __('account.avatar.description') }}</x-ui.text>
        <div class="flex flex-wrap items-center gap-group">
            <x-ui.avatar :name="$account->name" :src="$avatar" size="lg" data-account-avatar-current>{{ $initials }}</x-ui.avatar>
            <div class="grid gap-field">
                <x-ui.heading level="3" size="label">{{ __('account.avatar.current') }}</x-ui.heading>
                @if ($avatar)
                    <a class="ds-text-link text-sm text-danger" href="{{ route('account.avatar.edit', ['confirm_remove' => 1]) }}">{{ __('account.avatar.remove') }}</a>
                @endif
            </div>
        </div>
        <form action="{{ route('account.avatar.update') }}" method="post" enctype="multipart/form-data" id="account-avatar-form" class="grid gap-field">
            @csrf
            @method('PUT')
            <x-ui.label for="account-avatar-photo">{{ __('account.avatar.file') }}</x-ui.label>
            <x-ui.input id="account-avatar-photo" name="photo" type="file" size="lg" accept="image/jpeg,image/png,image/webp"
                aria-describedby="account-avatar-photo-hint" :error="$photoError ?: null" required data-overlay-initial />
            <x-ui.text id="account-avatar-photo-hint" tone="muted" size="sm">{{ __('account.avatar.file_hint') }}</x-ui.text>
            @if ($photoError)
                <p id="account-avatar-photo-error" class="text-sm text-danger" role="alert">{{ $photoError }}</p>
            @endif
        </form>
        <x-slot:footer>
            <x-ui.button :href="route('account.profile.show')" variant="outline" size="lg" data-overlay-cancel>{{ __('account.avatar.cancel') }}</x-ui.button>
            <x-ui.button type="submit" size="lg" form="account-avatar-form">{{ __('account.avatar.save') }}</x-ui.button>
        </x-slot:footer>
    </x-composite.dialog>
@endif
