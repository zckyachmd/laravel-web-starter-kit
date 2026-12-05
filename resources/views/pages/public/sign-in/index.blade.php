<x-layouts::auth :title="__('public.sign_in')" :description="__('public.sign_in_unavailable')">
    <x-ui.button :href="route('public.home')" variant="outline">{{ __('public.back_home') }}</x-ui.button>
</x-layouts::auth>
