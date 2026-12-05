@props(['field', 'live' => false, 'link' => null])

@php
    [$name, $type, $autocomplete] = match ($field) {
        'email' => ['email', 'email', 'email'],
        'name' => ['name', 'text', 'name'],
        'login' => ['login', 'text', 'username'],
        'password' => ['password', 'password', 'current-password'],
        'new_password' => ['password', 'password', 'new-password'],
        'password_confirmation' => ['password_confirmation', 'password', 'new-password'],
        'code' => ['code', 'text', 'one-time-code'],
        'recovery_code' => ['recovery_code', 'text', 'off'],
    };
    $id = 'auth-'.$field;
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
    @if ($field === 'code')
        <div class="auth-code" data-auth-otp-group>
            <div class="auth-code__slots" aria-hidden="true">
                @for ($index = 0; $index < 6; $index++)
                    <span></span>
                @endfor
            </div>
            <x-ui.input
                :id="$id"
                :name="$live ? $name : null"
                :error="$error"
                :aria-describedby="$id.'-hint'"
                autocomplete="one-time-code"
                inputmode="numeric"
                maxlength="6"
                pattern="[0-9]{6}"
                spellcheck="false"
                required
                class="auth-code__input"
                data-auth-otp
            />
        </div>
    @else
        <x-ui.input
            :id="$id"
            :name="$live ? $name : null"
            :type="$type"
            :reveal="$type === 'password'"
            :error="$error"
            :aria-describedby="$hint ? $id.'-hint' : null"
            :autocomplete="$live ? $autocomplete : 'off'"
            :required="$live"
            :spellcheck="$field === 'recovery_code' ? 'false' : null"
        />
    @endif
    @if ($hint)
        <small id="{{ $id }}-hint">{{ $hint }}</small>
    @endif
    @if ($error)
        <small id="{{ $id }}-error">{{ $error }}</small>
    @endif
</div>
