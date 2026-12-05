@props(['urls'])

@php
    $locales = ['en' => 'English', 'id' => 'Bahasa Indonesia'];
    $activeLocale = app()->isLocale('id') ? 'id' : 'en';
    $label = __('ui.language');
@endphp

<details class="app-shell-utility app-shell-language-menu" name="workspace-preferences">
    <summary aria-label="{{ $label }}: {{ $locales[$activeLocale] }}">
        <x-layouts::admin.components.locale-flag :locale="$activeLocale" />
        <span class="app-shell-utility__label" aria-hidden="true">{{ $label }}</span>
    </summary>
    <div class="app-shell-utility__surface">
        @foreach ($locales as $locale => $name)
            <a class="app-shell-menu-row" lang="{{ $locale }}" hreflang="{{ $locale }}" href="{{ $urls[$locale] }}"
                @if ($locale === $activeLocale) aria-current="true" @endif>
                <x-layouts::admin.components.locale-flag :$locale />
                <span>{{ $name }}</span>
                @if ($locale === $activeLocale)
                    <x-ui.icon name="check" size="sm" />
                @endif
            </a>
        @endforeach
    </div>
</details>
