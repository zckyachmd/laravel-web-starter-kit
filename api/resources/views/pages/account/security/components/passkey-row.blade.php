@props(['passkey', 'timezone'])

@php
    $renameErrors = $errors->getBag('renamePasskey'.$passkey->id);
    $used = $passkey->last_used_at?->copy()->timezone($timezone)->locale(app()->getLocale());
    $created = $passkey->created_at?->copy()->timezone($timezone)->locale(app()->getLocale());
@endphp

<li class="account-passkey-entry" data-account-passkey>
    <details @if ($renameErrors->any()) open @endif>
        <summary class="account-passkey-entry__summary">
            <span class="account-security-feature__icon"><x-ui.icon name="key" size="sm" /></span>
            <span class="account-passkey-entry__identity">
                <strong class="account-passkey-entry__name">{{ $passkey->name }}</strong>
                <span class="account-passkey-entry__meta">
                    @if ($used)
                        {{ __('account-security.passkeys.used') }} · <time datetime="{{ $used->toAtomString() }}">{{ $used->translatedFormat('j M Y, H:i') }}</time>
                    @else
                        {{ __('account-security.passkeys.unused') }}
                    @endif
                </span>
            </span>
            <span class="account-passkey-entry__manage">
                {{ __('account-security.passkeys.manage') }}
                <x-ui.icon name="chevron-down" size="sm" />
            </span>
        </summary>
        <div class="account-passkey-entry__body">
            @if ($created)
                <x-ui.text size="sm" tone="muted">{{ __('account-security.passkeys.created') }} · <time datetime="{{ $created->toAtomString() }}">{{ $created->translatedFormat('j M Y, H:i') }}</time></x-ui.text>
            @endif
            <form class="auth-form" method="post" action="{{ route('account.security.passkeys.update', $passkey) }}">
                @csrf
                @method('PATCH')
                <div class="auth-field">
                    <x-ui.label :for="'passkey-label-'.$passkey->id">{{ __('account-security.passkeys.name') }}</x-ui.label>
                    <x-ui.input :id="'passkey-label-'.$passkey->id" name="name" required maxlength="100"
                        :value="$renameErrors->any() && is_string(old('name')) ? old('name') : $passkey->name"
                        :error="$renameErrors->first('name')" />
                    @if ($renameErrors->has('name'))
                        <x-ui.field-error :for="'passkey-label-'.$passkey->id">{{ $renameErrors->first('name') }}</x-ui.field-error>
                    @endif
                </div>
                <div class="account-security-inline-actions">
                    <x-ui.button type="submit" size="sm">{{ __('account-security.passkeys.save_name') }}</x-ui.button>
                    <x-ui.button :href="route('account.security.passkeys.remove.confirm', $passkey)" variant="outline" size="sm"
                        :aria-label="__('account-security.passkeys.remove_named', ['name' => $passkey->name])">{{ __('account-security.passkeys.remove') }}</x-ui.button>
                </div>
            </form>
        </div>
    </details>
</li>
