<?php

use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Js;

$reactEntry = null;

if ($status >= 400 && $status < 500 && config('app.react_workspace') === true) {
    try {
        $vite = app(Vite::class);
        if (! $vite->isRunningHot()) {
            // The optional enhancement must always load from this request's origin.
            $path = parse_url($vite->asset('resources/js/pages/errors/http-error.js'), PHP_URL_PATH);
            if (is_string($path) && str_starts_with($path, '/') && ! str_starts_with($path, '//') && ! str_contains($path, '\\')) {
                $reactEntry = $path;
            }
        }
    } catch (Throwable) {
        // A missing or damaged frontend build must never replace the native response.
    }
}

$locale = config('app.locale') === 'id' ? 'id' : 'en';
$brand = config('app.name') ?: 'Laravel';
$copy = [
    'status' => $status,
    'heading' => $status === 401 ? __('auth.unauthenticated', [], $locale) : __('errors.'.$messageKey.'.title', [], $locale),
    'description' => __('errors.'.$messageKey.'.description', [], $locale),
    'action' => __('public.'.($status === 503 ? 'retry' : 'back_home'), [], $locale),
    'home' => url('/'),
];
$theme = request()->attributes->get('account.theme') ?? request()->cookie('starter_kit_appearance');
$theme = in_array($theme, ['system', 'light', 'dark'], true) ? $theme : 'system';
$reference = Context::get('request_id');
?>
<!doctype html>
<html lang="<?= e($locale) ?>" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($copy['heading']) ?> · <?= e($brand) ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            --canvas: #f8f7f2;
            --surface: #fffef9;
            --muted-surface: #f1f0ea;
            --ink: #232323;
            --muted: #555550;
            --line: #deded6;
            --shadow: rgb(35 35 35 / 7%);
            display: grid;
            grid-template-rows: auto 1fr auto;
            min-height: 100vh;
            min-height: 100svh;
            margin: 0;
            padding-inline: clamp(1rem, 4vw, 3rem);
            background: var(--canvas);
            color: var(--ink);
            font: 1rem/1.58 system-ui, sans-serif;
        }
        header, footer { width: min(100%, 64rem); margin-inline: auto; padding-block: 0.875rem; overflow-wrap: anywhere; }
        header { display: flex; gap: 0.625rem; align-items: center; border-bottom: 1px solid var(--line); font-weight: 700; line-height: 1.35; }
        .brand-mark { display: grid; flex: none; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: 0.7rem; background: var(--ink); color: var(--surface); }
        footer { border-top: 1px solid var(--line); color: var(--muted); font-size: 0.8125rem; }
        main { display: grid; place-items: center; min-width: 0; padding-block: clamp(2rem, 8vw, 5rem); }
        article { width: min(100%, 46rem); min-width: 0; padding: clamp(1.25rem, 4vw, 2.75rem); border: 1px solid var(--line); border-radius: 1.25rem; background: var(--surface); box-shadow: 0 14px 32px var(--shadow); overflow-wrap: anywhere; }
        .error-main { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 9.5rem); gap: clamp(1.25rem, 4vw, 2rem); align-items: center; }
        .error-copy { min-width: 0; }
        h1 { margin: 0; max-width: 22ch; font-size: clamp(1.625rem, 4.2vw, 2.35rem); font-weight: 750; line-height: 1.13; letter-spacing: -0.04em; }
        .description { max-width: 43ch; margin: 0.75rem 0 1.5rem; color: var(--muted); }
        .status { display: inline-flex; align-items: center; gap: 0.45rem; margin: 0 0 0.9rem; padding: 0.2rem 0.55rem; border: 1px solid var(--line); border-radius: 0.5rem; background: var(--muted-surface); color: var(--ink); font-size: 0.6875rem; font-weight: 750; letter-spacing: 0.075em; }
        .status svg { flex: none; }
        .action { display: inline-flex; align-items: center; gap: 0.5rem; min-height: 2.75rem; padding: 0.5rem 0.875rem; border-radius: 0.75rem; background: var(--ink); color: var(--surface); font-size: 0.875rem; font-weight: 670; text-decoration: none; }
        .action:hover { text-decoration: underline; text-underline-offset: 0.22em; }
        .action:focus-visible { outline: 2px solid var(--ink); outline-offset: 3px; }
        .artwork { display: grid; place-items: center; aspect-ratio: 1; border: 1px solid var(--line); border-radius: 1rem; background: linear-gradient(135deg, var(--muted-surface), var(--canvas)); color: var(--muted); }
        .artwork svg { width: 49%; height: auto; }
        .reference { display: flex; gap: 0.25rem 0.75rem; flex-wrap: wrap; margin: 1.5rem 0 0; padding-top: 0.875rem; border-top: 1px solid var(--line); color: var(--muted); font-size: 0.8125rem; }
        .reference code { overflow-wrap: anywhere; }
        @media (max-width: 37rem) {
            main { align-items: start; }
            .error-main { grid-template-columns: minmax(0, 1fr); }
            .artwork { display: none; }
        }
        /* Keep standalone error pages independent of the application build. */
        html[data-theme="dark"] { color-scheme: dark; }
        html[data-theme="light"] { color-scheme: light; }
        html[data-theme="system"] { color-scheme: light dark; }
        body {
            --canvas: light-dark(#f8f7f2, #111111);
            --surface: light-dark(#fffef9, #1c1c1b);
            --muted-surface: light-dark(#f1f0ea, #252523);
            --ink: light-dark(#232323, #f5f5ef);
            --muted: light-dark(#555550, #bcbcb4);
            --line: light-dark(#deded6, #42423f);
            --shadow: light-dark(rgb(35 35 35 / 7%), rgb(0 0 0 / 27%));
        }
        @media (forced-colors: active) {
            .action, .brand-mark { border: 1px solid ButtonText; }
            .action:focus-visible { outline-color: Highlight; }
        }
    </style>
</head>
<body>
    <header>
        <span class="brand-mark" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 5-9 5-9-5 9-5ZM3 12l9 5 9-5M3 16l9 5 9-5"/></svg>
        </span>
        <span><?= e($brand) ?></span>
    </header>
    <main>
        <article aria-labelledby="error-title">
            <div class="error-main">
                <div class="error-copy"<?php if (isset($reactEntry)) { ?> id="error-copy-native"<?php } ?>>
                    <p class="status">
                        <svg aria-hidden="true" width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"><circle cx="8" cy="8" r="6"/><path d="M8 4.5v4M8 11h.01"/></svg>
                        <span>HTTP <?= e($status) ?></span>
                    </p>
                    <h1 id="error-title"><?= e($copy['heading']) ?></h1>
                    <p class="description"><?= e($copy['description']) ?></p>
                    <a class="action" href="<?= e($copy['home']) ?>">
                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m11 6-6 6 6 6M5 12h14"/></svg>
                        <?= e($copy['action']) ?>
                    </a>
                </div>
                <div class="artwork" aria-hidden="true">
                    <svg viewBox="0 0 72 72" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="8" y="15" width="56" height="42" rx="8"/>
                        <path d="M8 26h56M16 21h.01m5 0h.01m5 0h.01"/>
                        <circle cx="36" cy="41" r="9"/>
                        <path d="M36 37v4m0 4h.01"/>
                    </svg>
                </div>
            </div>
            <?php if (is_string($reference) && $reference !== '') { ?>
                <p class="reference"><span><?= e(__('errors.reference', [], $locale)) ?></span> <code><?= e($reference) ?></code></p>
            <?php } ?>
        </article>
    </main>
    <footer><?= e(__('public.copyright', ['year' => now()->year, 'app' => $brand], $locale)) ?></footer>
    <?php if (isset($reactEntry)) { ?>
        <script type="application/json" id="http-error-data"><?= Js::encode($copy) ?></script>
        <script type="module" src="<?= e($reactEntry) ?>"></script>
    <?php } ?>
</body>
</html>
