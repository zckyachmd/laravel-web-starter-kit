@props(['name', 'initial' => null, 'hint' => null])

@php
    [$type, $autocomplete, $limit] = match ($name) {
        'name' => ['text', 'name', 255],
        'username' => ['text', 'username', 32],
        'email' => ['email', 'email', 254],
        'current_password' => ['password', 'current-password', null],
    };
    $id = 'profile-'.$name;
    $value = $type === 'password' ? null : old($name, $initial);
    $error = ($errors ?? null)?->first($name) ?: null;
@endphp

<div class="grid min-w-0 gap-field">
    <x-ui.label :for="$id">{{ __('auth-screens.fields.'.$name) }}</x-ui.label>
    @if ($hint)
        <x-ui.text :id="$id.'-hint'" size="sm" tone="muted">{{ $hint }}</x-ui.text>
    @endif
    <x-ui.input :id="$id" :$name :$type :$autocomplete :maxlength="$limit"
        :value="is_string($value) ? $value : null" :$error :reveal="$type === 'password'"
        :aria-describedby="$hint ? $id.'-hint' : null" required />
    @if ($error)
        <small id="{{ $id }}-error" class="text-danger">{{ $error }}</small>
    @endif
</div>
