<x-layouts::auth :title="__('public.sign_in')">
    <h1>{{ __('public.sign_in') }}</h1>
    <p>{{ __('public.sign_in_unavailable') }}</p>
    <x-ui.button :href="route('public.home')" variant="outline">{{ __('public.back_home') }}</x-ui.button>
</x-layouts::auth>
