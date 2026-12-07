@php
    $locales = ['en' => 'English', 'id' => 'Bahasa Indonesia'];
    $activeLocale = app()->isLocale('id') ? 'id' : 'en';
@endphp
<div class="auth-preferences" data-auth-preferences>
    @if (request()->attributes->has('account.theme'))
        @if (! \Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::emailVerification()) || auth()->user()?->hasVerifiedEmail())
            <x-ui.button :href="route('account.preferences.edit')" variant="ghost" icon="sliders" :label="__('account.preferences.title')" />
        @endif
    @else
        <details class="auth-language" data-auth-language>
            <summary class="ui-button ui-button--ghost ui-button--icon" aria-label="{{ __('ui.language') }}: {{ $locales[$activeLocale] }}">
                <x-layouts::shared.locale-flag :locale="$activeLocale" />
            </summary>
            <div class="auth-language__options">
                @foreach ($locales as $locale => $name)
                    <a href="{{ request()->fullUrlWithQuery(['lang' => $locale]) }}" lang="{{ $locale }}" hreflang="{{ $locale }}"
                        @if ($locale === $activeLocale) aria-current="true" @endif>
                        <x-layouts::shared.locale-flag :$locale />
                        <span>{{ $name }}</span>
                        @if ($locale === $activeLocale)
                            <x-ui.icon name="check" size="sm" />
                        @endif
                    </a>
                @endforeach
            </div>
        </details>
        <x-ui.button variant="ghost" size="icon" :label="__('ui.appearance')" aria-pressed="false" data-ui-appearance hidden>
            <x-ui.icon name="moon" class="auth-theme-moon" />
            <x-ui.icon name="sun" class="auth-theme-sun" />
        </x-ui.button>
    @endif
</div>
