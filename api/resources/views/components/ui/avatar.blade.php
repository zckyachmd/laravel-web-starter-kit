@props(['name', 'src' => null, 'alt' => null, 'size' => 'md'])

@php($size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md')

<span role="img" aria-label="{{ ($src ? $alt : null) ?? $name }}" {{ $attributes->class(['ui-avatar', 'ui-avatar--'.$size]) }}>
    <span aria-hidden="true" data-ui-avatar-fallback>{{ trim((string) $slot) !== '' ? $slot : \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($name, 0, 1)) }}</span>
    @if ($src)
        <img src="{{ $src }}" alt="" aria-hidden="true" loading="lazy" data-ui-avatar-image>
    @endif
</span>
