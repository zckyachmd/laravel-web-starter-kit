<x-layouts::public :title="$page['label']" :description="$page['description']"
    :page-styles="['resources/css/pages/public/home.css']"
    :page-scripts="$reactLanding ? ['resources/js/react-users-pilot.js'] : []"
    :show-sign-in="$page['signIn'] !== null" :sign-in="$page['signIn']">
    <section class="public-hero" aria-labelledby="landing-title">
        {{-- The native anchor and React anchor use the same button roles; whitespace at this hydration boundary is significant. --}}
        <div class="public-hero__body" @if ($reactLanding) data-react-landing-intro @endif @if ($builtHero !== null) data-landing-hero-build @endif><?php if ($builtHero !== null) { echo $builtHero; } else { ?><div class="public-hero__intro"><span class="public-hero__label"><span aria-hidden="true"></span>{{ $page['label'] }}</span><h1 id="landing-title">{{ $page['title'] }}</h1><p>{{ $page['description'] }}</p></div>@if ($page['signIn'] !== null)<a href="{{ $page['signIn']['href'] }}" class="ui-button ui-button--primary ui-button--lg">{{ $page['signIn']['label'] }}</a>@endif<?php } ?></div>
        @if ($reactLanding)
            <script type="application/json" id="landing-hero-data">{!! \Illuminate\Support\Js::encode($page) !!}</script>
        @endif
        <div class="public-hero__artwork" aria-hidden="true">
            <div class="public-hero__emblem">
                <x-layouts::public.components.brand-mark :size="72" />
            </div>
        </div>
    </section>
</x-layouts::public>
