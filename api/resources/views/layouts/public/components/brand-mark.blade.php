@props(['size'])

@if (filled(config('app.brand_logo')))
    <img src="{{ asset(config('app.brand_logo')) }}" width="{{ $size }}" height="{{ $size }}" alt="">
@else
    <x-ui.icon :name="config('app.brand_icon') ?: 'layers'" />
@endif
