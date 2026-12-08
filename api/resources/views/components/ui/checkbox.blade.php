@props(['checked' => false])

<input
    type="checkbox"
    @checked($checked)
    {{ $attributes->except('type')->class(['ui-choice', 'ui-choice--checkbox']) }}
>
