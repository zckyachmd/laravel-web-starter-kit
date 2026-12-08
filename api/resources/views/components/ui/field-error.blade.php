@props(['for'])

<p {{ $attributes->merge(['id' => $for.'-error', 'class' => 'ui-field-error']) }}>{{ $slot }}</p>
