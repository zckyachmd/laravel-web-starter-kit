@props(['type' => 'text', 'size' => 'md', 'error' => null, 'reveal' => false])

@php
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $nativeType = strtolower((string) $type);
    $revealsPassword = $nativeType === 'password' && $reveal;
    $id = $attributes->get('id');

    if (in_array($nativeType, ['file', 'password'], true)) {
        $attributes = $attributes->except('value');
    }
    if ($revealsPassword && ! $id) {
        $id = 'password-'.\Illuminate\Support\Str::uuid();
        $attributes = $attributes->except('id')->merge(['id' => $id]);
    }

    $describedBy = trim(implode(' ', array_filter([
        $attributes->get('aria-describedby'),
        $error && $id ? $id.'-error' : null,
    ])));
    $invalid = $error ? 'true' : $attributes->get('aria-invalid');
@endphp

@if ($revealsPassword)
    <div class="ui-password-input" data-ui-password>
@endif
<input
    type="{{ $type }}"
    @if ($revealsPassword) data-ui-password-control @endif
    {{ $attributes->except(['aria-invalid', 'aria-describedby'])->class([
        'ui-input',
        'ui-input--'.$size,
        'ui-file-input' => $nativeType === 'file',
        'ui-password-input__control' => $revealsPassword,
    ])->merge([
        'aria-invalid' => $invalid,
        'aria-describedby' => $describedBy ?: null,
    ]) }}
>
@if ($revealsPassword)
        <x-ui.button
            :label="__('ui.show_password')"
            variant="ghost"
            size="sm"
            class="ui-icon-button ui-password-input__toggle"
            aria-controls="{{ $id }}"
            aria-pressed="false"
            tabindex="-1"
            title="{{ __('ui.password_shortcut') }}"
            data-ui-password-toggle
            hidden
        >
            <x-ui.icon name="eye" data-ui-password-eye />
            <x-ui.icon name="eye-off" data-ui-password-eye-off hidden />
        </x-ui.button>

        <span id="{{ $id }}-shortcut" class="sr-only" data-ui-password-shortcut hidden>{{ __('ui.password_shortcut') }}</span>
    </div>
@endif
