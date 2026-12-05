<x-layouts::public :title="__('auth-screens.catalog')" :theme="$theme" :show-sign-in="false" :page-styles="['resources/css/layouts/auth.css']">
    <section class="auth-catalog" aria-labelledby="auth-catalog-title">
        <h1 id="auth-catalog-title">{{ __('auth-screens.catalog') }}</h1>
        <ul>
            @foreach ($keys as $index => $key)
                <li><a href="{{ $screens[$index] }}">{{ __('auth-screens.screens.'.$key.'.title') }}</a></li>
            @endforeach
        </ul>
    </section>
</x-layouts::public>
