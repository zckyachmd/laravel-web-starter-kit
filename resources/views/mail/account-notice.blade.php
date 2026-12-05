<x-mail::message>
# {{ $heading }}

{{ $messageText }}

@if (filled($actionUrl ?? null) && filled($actionLabel ?? null))
<x-mail::button :url="$actionUrl">
{{ $actionLabel }}
</x-mail::button>

{{ __('public.mail_alternate_link') }} {{ $actionUrl }}
@endif

{{ config('app.name') }}
</x-mail::message>
