@props(['checked' => false])

<input
    type="radio"
    @checked($checked)
    {{ $attributes->except('type')->class(['ui-choice', 'ui-choice--radio']) }}
>
