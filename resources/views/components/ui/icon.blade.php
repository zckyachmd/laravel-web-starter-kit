@props(['name', 'size' => 'md', 'label' => null])

@php($size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md')

<svg
    viewBox="0 0 24 24"
    @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif
    focusable="false"
    {{ $attributes->class(['ui-icon', 'ui-icon--'.$size]) }}
>
    @switch($name)
        @case('check')
            <path d="m5 12 4 4L19 6" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42" />
            @break
        @case('moon')
            <path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z" />
            @break
        @case('monitor')
            <rect x="3" y="4" width="18" height="13" rx="2" />
            <path d="M8 21h8m-4-4v4" />
            @break
        @case('info')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5m0-8h.01" />
            @break
        @case('eye')
            <g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <path d="M2.5 12s3.5-5.5 9.5-5.5 9.5 5.5 9.5 5.5-3.5 5.5-9.5 5.5S2.5 12 2.5 12Z" />
                <circle cx="12" cy="12" r="2.3" />
            </g>
            @break
        @case('eye-off')
            <g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <path d="m3 3 18 18M9.3 6.9A10 10 0 0 1 12 6.5c6 0 9.5 5.5 9.5 5.5a14 14 0 0 1-2.8 3.1M6.2 8.3A15 15 0 0 0 2.5 12s3.5 5.5 9.5 5.5a9 9 0 0 0 3-.5" />
            </g>
            @break
        @default
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5m0-8h.01" />
    @endswitch
</svg>
