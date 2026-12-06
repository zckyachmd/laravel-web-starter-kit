<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')" :eyebrow="__('public.mail_account_notice')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>
<x-slot:head>
<style>
@media only screen and (max-width: 600px) {
    td.body { padding-right: 12px !important; padding-left: 12px !important; }
    .letterhead { width: 100% !important; }
    .header { padding-right: 12px !important; padding-left: 12px !important; }
    .inner-body .content-cell { padding: 24px 20px !important; }
    .inner-body h1 { font-size: 26px !important; line-height: 1.2 !important; }
}
@media (prefers-color-scheme: dark) {
    body, .wrapper, td.body { background-color: #141414 !important; color: #f5f5ef !important; }
    .inner-body, .panel-content { background-color: #20201f !important; border-color: #454541 !important; color: #f5f5ef !important; }
    h1, h2, h3, a, .header a, .inner-body a { color: #f5f5ef !important; }
    p, .subcopy p, .footer p { color: #cdcdc4 !important; }
    .letterhead-monogram { color: #181818 !important; background-color: #f5f5ef !important; }
    .letterhead-label { color: #cdcdc4 !important; }
    .subcopy-box { color: #cdcdc4 !important; background-color: #2a2a27 !important; border-color: #454541 !important; }
    a.button-primary { color: #181818 !important; background-color: #f5f5ef !important; border-color: #f5f5ef !important; }
}
</style>
</x-slot:head>

# {{ $heading }}

{{ $messageText }}

@isset($ignoreText)
{{ $ignoreText }}
@endisset

@if (filled($actionUrl ?? null) && filled($actionLabel ?? null))
<x-mail::button :url="$actionUrl" align="left">
{{ $actionLabel }}
</x-mail::button>

<x-slot:subcopy>
<x-mail::subcopy>
**{{ __('public.mail_recovery_label') }}**

{{ __('public.mail_alternate_link') }}

{{ $actionUrl }}
</x-mail::subcopy>
</x-slot:subcopy>
@endif

<x-slot:footer>
<x-mail::footer>
{{ __('public.copyright', ['year' => now()->year, 'app' => config('app.name')]) }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
