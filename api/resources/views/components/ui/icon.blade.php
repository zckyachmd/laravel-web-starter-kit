@props(['name', 'size' => 'md', 'label' => null])

@php($size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md')

<svg
    viewBox="0 0 24 24"
    @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif
    focusable="false"
    {{ $attributes->class(['ui-icon', 'ui-icon--'.$size]) }}
>
    @switch($name)
        @case('grid')
            <rect x="4" y="4" width="6" height="6" /><rect x="14" y="4" width="6" height="6" /><rect x="4" y="14" width="6" height="6" /><rect x="14" y="14" width="6" height="6" />
            @break
        @case('activity')
            <path d="M3 12h4l3-6 4 12 3-6h4" />
            @break
        @case('archive')
            <path d="M4 8h16v12H4zM3 4h18v4H3zM10 12h4" />
            @break
        @case('bell')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" />
            @break
        @case('user')
            <circle cx="12" cy="8" r="3" /><path d="M5 21v-2a7 7 0 0 1 14 0v2" />
            @break
        @case('log-out')
            <path d="M11 4H5v16h6m3-4 4-4-4-4m-5 4h11" />
            @break
        @case('lock')
            <rect x="5" y="10" width="14" height="11" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3" />
            @break
        @case('key')
            <path d="M21 7a5 5 0 0 1-6.8 4.7L7 19H3v-4l7.3-7.2A5 5 0 1 1 21 7Z" /><path d="M17 7h.01" />
            @break
        @case('shield')
            <path d="M12 3 5 6v5c0 4 3 8 7 10 4-2 7-6 7-10V6zM9 12l2 2 4-4" />
            @break
        @case('users')
            <circle cx="9" cy="8" r="3" /><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m5 9v-2a6 6 0 0 0-3-5" />
            @break
        @case('book')
            <path d="M12 6C9 4 6 4 3 5v14c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1Zm0 0v14" />
            @break
        @case('layers')
            <path d="m12 3 9 4.5-9 4.5-9-4.5L12 3Zm-9 9 9 4.5 9-4.5m-18 4.5 9 4.5 9-4.5" />
            @break
        @case('folder')
            <path d="M4 5h5l2 2h9v12H4z" />
            @break
        @case('panel-left')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="M9 5v14" />
            @break
        @case('circle-check')
            <circle cx="12" cy="12" r="9" />
            <path d="m8.5 12 2.25 2.25L15.5 9.5" />
            @break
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
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16" />
            @break
        @case('globe')
            <circle cx="12" cy="12" r="9" />
            <path d="M3 12h18m-9-9c2.6 2.4 4 5.4 4 9s-1.4 6.6-4 9c-2.6-2.4-4-5.4-4-9s1.4-6.6 4-9Z" />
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
        @case('search')
            <circle cx="10.5" cy="10.5" r="5.75" /><path d="m15 15 4 4" />
            @break
        @case('sliders')
            <path d="M4 7h5m4 0h7M4 17h9m4 0h3M9 4v6m4 4v6" />
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path d="M16 3v4M8 3v4M3 10h18" />
            @break
        @case('filter')
            <path d="M4 5h16l-6 7v6l-4-2v-4L4 5Z" />
            @break
        @case('filter-x')
            <path d="M20 4H4l6 7v5l3 2m7-14-5 5m1 3 5 5m0-5-5 5" />
            @break
        @case('reset')
            <path d="M4 11a8 8 0 1 1 2.4 6.7M4 5v6h6" />
            @break
        @case('chevron-right')
            <path d="m10 6 6 6-6 6" />
            @break
        @case('search-x')
            <circle cx="10.5" cy="10.5" r="5.75" />
            <path d="m15 15 4 4m-10-7 3-3m-3 0 3 3" />
            @break
        @case('chevron-down')
            <path d="m6 9 6 6 6-6" />
            @break
        @case('sort-both')
            <path d="m8 9 4-4 4 4m-8 6 4 4 4-4" />
            @break
        @case('sort-up')
            <path d="M12 19V5m-5 5 5-5 5 5" />
            @break
        @case('sort-down')
            <path d="M12 5v14m-5-5 5 5 5-5" />
            @break
        @case('more-vertical')
            <circle cx="12" cy="5" r="1" /><circle cx="12" cy="12" r="1" /><circle cx="12" cy="19" r="1" />
            @break
        @case('x')
            <path d="M6 6l12 12M18 6 6 18" />
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
            @break
        @case('chevron-left')
            <path d="m14 6-6 6 6 6" />
            @break
        @case('chevron-up')
            <path d="m6 15 6-6 6 6" />
            @break
        @default
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5m0-8h.01" />
    @endswitch
</svg>
