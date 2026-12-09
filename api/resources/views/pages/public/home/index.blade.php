@php
    $reactLanding = ($landingPilot ?? false) || config('app.react_workspace') === true;
    $pageScripts = $reactLanding ? ['resources/js/react-users-pilot.js'] : [];
    $signInUrl = Route::has('login') ? route('login') : (Route::has('public.sign-in') ? route('public.sign-in') : null);
    $page = [
        'label' => __('public.home'),
        'title' => __('public.welcome', ['app' => config('app.name')]),
        'description' => $signInUrl === null ? __('public.intro_public') : __('public.intro'),
        'signIn' => $signInUrl === null ? null : ['href' => $signInUrl, 'label' => __('public.sign_in')],
    ];
@endphp

<x-layouts::public :title="$page['label']" :description="$page['description']" :page-styles="['resources/css/pages/public/home.css']" :$pageScripts>
    <section class="public-hero" aria-labelledby="landing-title">
        {{-- The native anchor and React anchor use the same button roles; whitespace at this hydration boundary is significant. --}}
        <div class="public-hero__body" @if ($reactLanding) data-react-landing-intro @endif><div class="public-hero__intro"><span class="public-hero__label"><span aria-hidden="true"></span>{{ $page['label'] }}</span><h1 id="landing-title">{{ $page['title'] }}</h1><p>{{ $page['description'] }}</p></div>@if ($page['signIn'] !== null)<a href="{{ $page['signIn']['href'] }}" class="ui-button ui-button--primary ui-button--lg">{{ $page['signIn']['label'] }}</a>@endif</div>
        @if ($reactLanding)
            <script type="application/json" id="landing-hero-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>
        @endif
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
