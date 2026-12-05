@php
    $locale = config('app.locale') === 'id' ? 'id' : 'en';
    $brand = config('app.name') ?: 'Laravel';
    $heading = $status === 401 ? __('app.unauthenticated', [], $locale) : __('errors.'.$messageKey.'.title', [], $locale);
    $reference = \Illuminate\Support\Facades\Context::get('request_id');
@endphp
<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $heading }} · {{ $brand }}</title>
    <style>
        * { box-sizing: border-box; }
        body { display: grid; grid-template-rows: auto 1fr auto; min-height: 100vh; min-height: 100svh; margin: 0; padding-inline: clamp(1rem, 4vw, 3rem); background: #f9f9f6; color: #242423; font: 1rem/1.6 system-ui, sans-serif; }
        header, footer { width: min(100%, 82rem); margin-inline: auto; padding-block: 1rem; overflow-wrap: anywhere; }
        header { border-bottom: 1px solid #dfdfd7; font-weight: 700; }
        footer { border-top: 1px solid #dfdfd7; font-size: 0.8125rem; }
        main { display: grid; place-items: center; min-width: 0; padding-block: 2.25rem; }
        article { width: min(100%, 34rem); padding: clamp(1.25rem, 5vw, 2.5rem); border: 1px solid #dfdfd7; border-radius: 1.25rem; background: #fffefa; overflow-wrap: anywhere; }
        h1 { margin: 0; font-size: clamp(1.625rem, 5vw, 2.25rem); line-height: 1.17; letter-spacing: -0.035em; }
        p { margin: 0.75rem 0 1.25rem; }
        .status { display: inline-block; margin: 0 0 1rem; padding: 0.25rem 0.625rem; border: 1px solid currentColor; border-radius: 0.5rem; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.075em; }
        .action { display: inline-flex; align-items: center; min-height: 2.75rem; padding: 0.5rem 0.875rem; border-radius: 0.75rem; background: #242423; color: #fffefa; font-weight: 650; text-decoration: none; }
        .action:hover { text-decoration: underline; text-underline-offset: 0.2em; }
        a:focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }
        .action:focus-visible { outline-color: #242423; }
        .reference { margin: 1.25rem 0 0; padding-top: 0.875rem; border-top: 1px solid #dfdfd7; font-size: 0.8125rem; }
        @media (prefers-color-scheme: dark) {
            body { background: #181818; color: #f4f4f0; }
            header, article, footer, .reference { border-color: #414140; }
            article { background: #222221; }
            .action { background: #f4f4f0; color: #181818; }
            .action:focus-visible { outline-color: #f4f4f0; }
        }
        @media (forced-colors: active) { .action { border: 1px solid ButtonText; } .action:focus-visible { outline-color: Highlight; } }
    </style>
</head>
<body>
    <header>{{ $brand }}</header>
    <main>
        <article aria-labelledby="error-title">
            <p class="status">HTTP {{ $status }}</p>
            <h1 id="error-title">{{ $heading }}</h1>
            <p>{{ __('errors.'.$messageKey.'.description', [], $locale) }}</p>
            <a class="action" href="{{ url('/') }}">{{ __('public.back_home', [], $locale) }}</a>
            @if (is_string($reference) && $reference !== '')
                <p class="reference">{{ __('errors.reference', [], $locale) }} <code>{{ $reference }}</code></p>
            @endif
        </article>
    </main>
    <footer>{{ __('public.copyright', ['year' => now()->year, 'app' => $brand], $locale) }}</footer>
</body>
</html>
