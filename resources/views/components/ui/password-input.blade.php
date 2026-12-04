@props(['size' => 'md', 'error' => null])

@php
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $id = $attributes->get('id') ?: 'password-'.\Illuminate\Support\Str::uuid();
@endphp

<div class="ui-password-input" data-ui-password>
    <x-ui.input
        id="{{ $id }}"
        type="password"
        :size="$size"
        :error="$error"
        data-ui-password-control
        {{ $attributes->except(['id', 'type', 'value'])->class(['ui-password-input__control']) }}
    />

    <x-ui.icon-button
        :label="__('ui.show_password')"
        size="sm"
        class="ui-password-input__toggle"
        aria-controls="{{ $id }}"
        aria-pressed="false"
        tabindex="-1"
        title="{{ __('ui.password_shortcut') }}"
        data-ui-password-toggle
        hidden
    >
        <x-ui.icon name="eye" data-ui-password-eye />
        <x-ui.icon name="eye-off" data-ui-password-eye-off hidden />
    </x-ui.icon-button>

    <span id="{{ $id }}-shortcut" class="sr-only" data-ui-password-shortcut hidden>{{ __('ui.password_shortcut') }}</span>
</div>
