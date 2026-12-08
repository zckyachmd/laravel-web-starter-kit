@props(['checked' => false])

<input
    type="checkbox"
    role="switch"
    @checked($checked)
    {{ $attributes->except(['type', 'role'])->class(['ui-switch']) }}
>
