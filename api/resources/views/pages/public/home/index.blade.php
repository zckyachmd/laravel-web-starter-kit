@php
    $reactLanding = ($landingPilot ?? false) || config('app.react_workspace') === true;
    $pageScripts = $reactLanding ? ['resources/js/react-users-pilot.js'] : [];
@endphp

<x-layouts::public :title="__('public.home')" :description="__('public.intro')" :page-styles="['resources/css/pages/public/home.css']" :$pageScripts>
    <section class="public-hero" aria-labelledby="landing-title">
        <div class="public-hero__body">
            {{-- Keep the React hydration boundary free of Blade-only whitespace. --}}
            <div class="public-hero__intro" @if ($reactLanding) data-react-landing-intro @endif><span class="public-hero__label"><span aria-hidden="true"></span>{{ __('public.home') }}</span><h1 id="landing-title">{{ __('public.welcome', ['app' => config('app.name')]) }}</h1><p>{{ __('public.intro') }}</p></div>
            @if (Route::has('login') || Route::has('public.sign-in'))
                <x-ui.button :href="Route::has('login') ? route('login') : route('public.sign-in')" size="lg">
                    {{ __('public.sign_in') }}
                </x-ui.button>
            @endif
        </div>
        <div class="public-hero__artwork" aria-hidden="true">
            <div class="public-hero__emblem">
                @if (filled(config('app.brand_logo')))
                    <img src="{{ asset(config('app.brand_logo')) }}" width="72" height="72" alt="">
                @else
                    <x-ui.icon :name="config('app.brand_icon') ?: 'layers'" />
                @endif
            </div>
        </div>
    </section>
</x-layouts::public>
