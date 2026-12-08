@props(['name', 'initial' => null, 'hint' => null, 'desktopHint' => false, 'error' => null])

@php
    [$type, $autocomplete, $limit] = match ($name) {
        'name' => ['text', 'name', 255],
        'username' => ['text', 'username', 32],
        'email' => ['email', 'email', 254],
        'current_password' => ['password', 'current-password', null],
    };
    $id = 'profile-'.$name;
    $value = $type === 'password' ? null : old($name, $initial);
@endphp

<div class="account-profile-field grid min-w-0 gap-field">
    <x-ui.label :for="$id">{{ __('auth-screens.fields.'.$name) }}</x-ui.label>
    <x-ui.input size="lg" :id="$id" :$name :$type :$autocomplete :maxlength="$limit"
        :value="is_string($value) ? $value : null" :$error :reveal="$type === 'password'"
        :aria-describedby="$hint ? $id.'-hint' : null" required />
    @if ($hint)
        <x-ui.text :id="$id.'-hint'" size="sm" tone="muted" :class="$desktopHint ? 'account-profile-desktop-hint' : null">{{ $hint }}</x-ui.text>
    @endif
    @if ($error)
        <small id="{{ $id }}-error" class="text-danger">{{ $error }}</small>
    @endif
</div>
