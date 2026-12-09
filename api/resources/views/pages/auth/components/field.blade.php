@props(['field', 'live' => false, 'link' => null, 'initialValue' => null, 'errorBag' => 'default', 'reactField' => false, 'readOnly' => false, 'inlineErrorFirst' => false, 'loginField' => null])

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
    $mountReact = $reactField && $live && ! $link && in_array($field, ['login', 'name', 'username', 'email'], true);
    $label = $loginField['label'] ?? __('auth-screens.fields.'.$field);
    if ($loginField !== null) {
        $value = $loginField['value'];
        $hint = $loginField['hint'];
        $error = $loginField['error'];
        $link = $loginField['link'];
    } else {
        $value = $live && $type !== 'password' ? ($readOnly ? $initialValue : old($name, $initialValue)) : null;
        $hint = $readOnly && $field === 'email'
            ? __('auth-screens.hints.reset_email')
            : (in_array($field, ['new_password', 'code', 'recovery_code'], true) ? __('auth-screens.hints.'.$field) : null);
        $error = $live ? (($errors ?? null)?->getBag($errorBag)->first($name) ?: null) : null;
    }
@endphp

<div class="auth-field" @if ($mountReact) data-auth-field-fallback @endif>
    <div class="auth-field__heading">
        <x-ui.label :for="$id">{{ $label }}</x-ui.label>
        @if ($link)
            <a class="auth-text-link" href="{{ $link['url'] }}">{{ $link['label'] }}</a>
        @endif
    </div>
    @if ($live && $field === 'code')
        <div class="auth-otp">
            <div class="auth-otp__slots" aria-hidden="true">
                @for ($index = 0; $index < 6; $index++)
                    <span data-auth-otp-slot></span>
                @endfor
            </div>
            <x-ui.input :id="$id" :name="$name" :error="$error" :aria-describedby="$id.'-hint'"
                autocomplete="one-time-code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required spellcheck="false" data-auth-otp />
        </div>
    @else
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
        :readonly="$readOnly"
        :spellcheck="in_array($field, ['code', 'recovery_code'], true) ? 'false' : null"
    />
    @endif
    @if ($error && $inlineErrorFirst)
        <x-ui.field-error :for="$id" role="alert">{{ $error }}</x-ui.field-error>
    @endif
    @if ($hint)
        <small id="{{ $id }}-hint">{{ $hint }}</small>
    @endif
    @if ($error && ! $inlineErrorFirst)
        <small id="{{ $id }}-error" class="ui-field-error" role="alert">{{ $error }}</small>
    @endif
</div>
@if ($mountReact)
    <div data-auth-text-field="{{ $field }}" hidden></div>
@endif
