@props(['title', 'description' => null, 'showSignIn' => true, 'signIn' => null, 'pageStyles' => [], 'pageScripts' => [], 'theme' => 'system', 'appearance' => false])

@php
    $preview = request()->routeIs('dev.*');
    $accountTheme = $preview ? null : request()->attributes->get('account.theme');
    $browserTheme = $preview ? null : request()->cookie('starter_kit_appearance');
    if ($showSignIn && $signIn === null && (Route::has('login') || Route::has('public.sign-in'))) {
        $signIn = ['href' => Route::has('login') ? route('login') : route('public.sign-in'), 'label' => __('public.sign_in')];
    }
    $initialTheme = $accountTheme ?? (in_array($browserTheme, ['system', 'light', 'dark'], true) ? $browserTheme : $theme);
@endphp

<!doctype html>
<html lang="{{ app()->getLocale() }}" data-theme="{{ $initialTheme }}" @if ($accountTheme) data-account-theme="{{ route('account.preferences.appearance.update') }}" @endif data-palette="sand" data-accent="zinc" @if (! $preview) data-appearance-options="system light dark" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    @if ($accountTheme && $appearance)
        <meta name="csrf-token" content="{{ csrf_token() }}">
    @endif
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @if (filled($description))
        <meta name="description" content="{{ $description }}">
    @endif
    @include('partials.head.appearance')
    @include('partials.head.fonts')
    @vite(['resources/css/app.css', 'resources/css/layouts/public.css', ...$pageStyles, ...$pageScripts])
</head>
<body class="public-page">
    <a class="public-skip" href="#public-content">{{ __('ui.shell.skip_to_content') }}</a>
    <header class="public-frame public-topbar">
        <a class="public-brand" href="{{ url('/') }}">
            <span class="public-brand__mark" aria-hidden="true">
                <x-layouts::public.components.brand-mark :size="36" />
            </span>
            <span>{{ config('app.name') }}</span>
        </a>
        @if ($showSignIn && $signIn !== null)
            <nav aria-label="{{ __('public.navigation') }}">
                <x-ui.button :href="$signIn['href']" variant="outline">
                    {{ $signIn['label'] }}
                </x-ui.button>
            </nav>
        @endif
        {{ $headerActions ?? '' }}
    </header>
    <main class="public-frame public-main" id="public-content" tabindex="-1">
        @if ($accountTheme && $appearance)
            <x-layouts::shared.appearance-feedback />
        @endif
        {{ $slot }}
    </main>
    <footer class="public-frame public-footer">
        {{ __('public.copyright', ['year' => now()->year, 'app' => config('app.name')]) }}
    </footer>
</body>
</html>
