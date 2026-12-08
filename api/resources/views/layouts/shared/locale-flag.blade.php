@props(['locale'])

<svg class="app-shell-locale-flag" viewBox="0 0 18 12" aria-hidden="true" focusable="false">
    <path fill="#fff" d="M0 0h18v12H0z"/>
    @if ($locale === 'id')
        <path fill="#d22630" d="M0 0h18v6H0z"/>
    @else
        <path stroke="#b22234" stroke-width="1.2" d="M0 .6h18M0 3h18M0 5.4h18M0 7.8h18M0 10.2h18"/>
        <path fill="#3c3b6e" d="M0 0h8v6.6H0z"/>
        <path stroke="#fff" stroke-width=".75" stroke-dasharray=".75 1.1" d="M1 1.4h6M1 3.3h6M1 5.2h6"/>
    @endif
</svg>
