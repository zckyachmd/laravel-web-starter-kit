@props(['field', 'live' => false, 'link' => null, 'initialValue' => null])

@php
    [$name, $type, $autocomplete] = match ($field) {
        'email' => ['email', 'email', 'email'],
        'username' => ['username', 'text', 'username'],
        'name' => ['name', 'text', 'name'],
        'login' => ['login', 'text', 'username'],
        'password' => ['password', 'password', 'current-password'],
        'current_password' => ['current_password', 'password', 'current-password'],
        'new_password' => ['password', 'password', 'new-password'],
        'password_confirmation' => ['password_confirmation', 'password', 'new-password'],
        'code' => ['code', 'text', 'one-time-code'],
        'recovery_code' => ['recovery_code', 'text', 'off'],
    };
    $id = 'auth-'.$field;
    $value = $live && $type !== 'password' ? old($name, $initialValue) : null;
    $hint = in_array($field, ['new_password', 'code', 'recovery_code'], true) ? __('auth-screens.hints.'.$field) : null;
    $error = $live ? (($errors ?? null)?->first($name) ?: null) : null;
@endphp

<div class="auth-field">
    <div class="auth-field__heading">
        <x-ui.label :for="$id">{{ __('auth-screens.fields.'.$field) }}</x-ui.label>
        @if ($link)
            <a class="auth-text-link" href="{{ $link['url'] }}">{{ $link['label'] }}</a>
        @endif
    </div>
    <x-ui.input
        :id="$id"
        :name="$live ? $name : null"
        :value="is_string($value) ? $value : null"
        :type="$type"
        :reveal="$type === 'password'"
        :error="$error"
        :aria-describedby="$hint ? $id.'-hint' : null"
        :autocomplete="$live ? $autocomplete : 'off'"
        :inputmode="$field === 'code' ? 'numeric' : null"
        :maxlength="$field === 'code' ? 6 : null"
        :pattern="$field === 'code' ? '[0-9]{6}' : null"
        :required="$live"
        :spellcheck="in_array($field, ['code', 'recovery_code'], true) ? 'false' : null"
    />
    @if ($hint)
        <small id="{{ $id }}-hint">{{ $hint }}</small>
    @endif
    @if ($error)
        <small id="{{ $id }}-error">{{ $error }}</small>
    @endif
</div>
