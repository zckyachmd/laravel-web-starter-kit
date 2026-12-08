<x-layouts::public :title="__('auth-screens.catalog')" :theme="$theme" :show-sign-in="false" :page-styles="['resources/css/layouts/auth.css']">
    <x-slot:headerActions>
        <x-ui.button :href="$themeUrl" variant="outline" size="icon" :icon="$theme === 'dark' ? 'sun' : 'moon'" :label="__('auth-screens.appearance')" />
    </x-slot:headerActions>

    <nav class="auth-catalog" aria-labelledby="auth-catalog-title">
        <header class="auth-intro">
            <h1 id="auth-catalog-title">{{ __('auth-screens.catalog') }}</h1>
            <p>{{ __('auth-screens.catalog_description') }}</p>
        </header>
        <div class="auth-catalog__groups">
            @foreach ($groups as $group => $urls)
                @php($kind = $group === 'security' ? 'security' : 'public')
                <section class="auth-catalog__group" aria-labelledby="auth-catalog-{{ $kind }}">
                    <div class="auth-catalog__heading">
                        <span class="auth-security-label__icon"><x-ui.icon :name="$kind === 'security' ? 'shield' : 'user'" /></span>
                        <div>
                            <h2 id="auth-catalog-{{ $kind }}">{{ __('auth-screens.'.$kind.'_group') }}</h2>
                            <p>{{ __('auth-screens.'.$kind.'_description') }}</p>
                        </div>
                    </div>
                    <ul>
                        @foreach ($urls as $key => $url)
                            <li>
                                <a href="{{ $url }}">
                                    <span>{{ __('auth-screens.screens.'.$key.'.title') }}</span>
                                    <x-ui.icon name="chevron-right" size="sm" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </nav>
</x-layouts::public>
