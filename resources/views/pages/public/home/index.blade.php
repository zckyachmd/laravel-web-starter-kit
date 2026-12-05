<x-layouts::public :title="__('public.home')" :description="__('public.intro')">
    <section class="public-hero" aria-labelledby="landing-title">
        <div class="public-hero__body">
            <h1 id="landing-title">{{ __('public.welcome', ['app' => config('app.name')]) }}</h1>
            <p>{{ __('public.intro') }}</p>
            <x-ui.button :href="Route::has('login') ? route('login') : route('public.sign-in')">
                {{ __('public.sign_in') }}
            </x-ui.button>
        </div>
        <div class="public-hero__mark" aria-hidden="true">
            <x-ui.icon :name="config('app.brand_icon') ?: 'layers'" class="public-hero__glyph" />
        </div>
    </section>
</x-layouts::public>
