@props(['url', 'eyebrow' => null])

@php
    $brand = trim(strip_tags((string) $slot));
    $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($brand ?: 'A', 0, 1));
@endphp

<tr>
    <td class="header" align="center">
        <table class="letterhead" width="570" align="center" role="presentation" cellspacing="0" cellpadding="0">
            <tr>
                <td class="letterhead-brand">
                    <table role="presentation" cellspacing="0" cellpadding="0">
                        <tr>
                            <td class="letterhead-monogram" width="36" height="36" align="center" aria-hidden="true">{{ $initial }}</td>
                            <td class="letterhead-name"><a href="{{ $url }}">{{ $slot }}</a></td>
                        </tr>
                    </table>
                </td>
                @if (filled($eyebrow))
                    <td class="letterhead-label" align="right">{{ $eyebrow }}</td>
                @endif
            </tr>
        </table>
    </td>
</tr>
