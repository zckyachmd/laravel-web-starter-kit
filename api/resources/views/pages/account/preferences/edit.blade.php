@php
    $preferencesPilot = request()->routeIs('account.preferences.pilot');
    $pageAssets = ['resources/css/pages/account/preferences.css'];
    if ($preferencesPilot) {
        $pageAssets[] = 'resources/js/react-users-pilot.js';
    }

    $languageNames = ['en' => 'English', 'id' => 'Bahasa Indonesia'];
    $themeOptions = ['light' => 'sun', 'dark' => 'moon', 'system' => 'monitor'];
    $appearanceError = $errors->first('appearance');
    $localeError = $errors->first('locale');
    $timezoneError = $errors->first('timezone');
    $fieldMessages = array_intersect_key($errors->getMessages(), array_flip(['appearance', 'locale', 'timezone']));
    $formMessages = array_diff_key($errors->getMessages(), $fieldMessages);
    $currentAppearance = old('appearance', $preference?->appearance);
    $currentLocale = old('locale', $preference?->locale) ?? '';
    $currentTimezone = old('timezone', $preference?->timezone) ?? '';
    $localNow = now($timezone)->locale(app()->getLocale());
@endphp

<x-pages::account.components.layout tab="preferences" :page-assets="$pageAssets">
    <div class="grid gap-group" data-account-preferences>
        @if (session('status') === 'account-preferences-updated')
            <x-composite.toast density="compact" variant="success" icon="circle-check" position="bottom-right" :duration="5000" :title="__('account.preferences.updated')" />
        @elseif (session('status') === 'account-preferences-reset')
            <x-composite.toast density="compact" variant="success" icon="circle-check" position="bottom-right" :duration="5000" :title="__('account.preferences.reset_done')" />
        @endif

        <x-composite.card class="account-preferences-card">
            <form action="{{ route('account.preferences.reset') }}" method="post" id="account-preferences-reset" hidden>
                @csrf
                @method('DELETE')
            </form>

            <form action="{{ route('account.preferences.update') }}" method="post" data-account-preferences-form>
                @csrf
                @method('PUT')

                <div class="account-preferences-fields grid gap-group">
                    <header class="grid gap-field">
                        <x-ui.heading level="2" size="subsection">{{ __('account.preferences.account_section') }}</x-ui.heading>
                        <x-ui.text tone="muted" size="sm">{{ __('account.preferences.saved_scope') }}</x-ui.text>
                    </header>

                    @if (count($fieldMessages) > 1 || $formMessages !== [])
                        <x-ui.alert variant="danger">{{ __('account.profile.correct_errors') }}</x-ui.alert>
                    @endif

                    <div class="grid gap-group sm:grid-cols-2">
                        <div class="grid min-w-0 content-start gap-field">
                            <x-ui.label for="preferences-locale">{{ __('account.preferences.locale') }}</x-ui.label>
                            <x-ui.select id="preferences-locale" name="locale" size="lg" :error="$localeError ?: null">
                                <option value="" @selected($currentLocale === '')>{{ __('account.preferences.inherit_value', ['value' => $languageNames[$defaultLocale]]) }}</option>
                                @foreach ($languageNames as $locale => $label)
                                    <option value="{{ $locale }}" lang="{{ $locale }}" @selected($currentLocale === $locale)>{{ $label }}</option>
                                @endforeach
                            </x-ui.select>
                            @if ($localeError)
                                <x-ui.field-error for="preferences-locale">{{ $localeError }}</x-ui.field-error>
                            @endif
                        </div>

                        <div class="grid min-w-0 content-start gap-field">
                            <x-ui.label for="preferences-timezone">{{ __('account.preferences.timezone') }}</x-ui.label>
                            <x-ui.select id="preferences-timezone" name="timezone" size="lg" searchable :error="$timezoneError ?: null" aria-describedby="preferences-timezone-clock">
                                <option value="" @selected($currentTimezone === '')>{{ __('account.preferences.inherit_value', ['value' => $defaultTimezone]) }}</option>
                                @foreach ($timezones as $identifier)
                                    <option value="{{ $identifier }}" @selected($currentTimezone === $identifier)>{{ $identifier }}</option>
                                @endforeach
                            </x-ui.select>
                            @if ($timezoneError)
                                <x-ui.field-error for="preferences-timezone">{{ $timezoneError }}</x-ui.field-error>
                            @endif
                            <x-ui.text id="preferences-timezone-clock" size="sm" tone="muted">
                                {{ __('account.preferences.effective_time', ['timezone' => $timezone]) }}:
                                <time datetime="{{ $localNow->toAtomString() }}">{{ $localNow->translatedFormat('j M, H:i') }}</time>
                            </x-ui.text>
                        </div>
                    </div>

                    <fieldset class="grid min-w-0 gap-action" aria-describedby="preferences-appearance-hint{{ $appearanceError ? ' preferences-appearance-error' : '' }}">
                        <legend class="mb-field font-semibold">{{ __('account.preferences.appearance') }}</legend>
                        <x-ui.text id="preferences-appearance-hint" size="sm" tone="muted">
                            {{ __('account.preferences.appearance_hint') }}
                            @if ($currentAppearance === null)
                                {{ __('account.preferences.appearance_inherited', ['theme' => __('account.preferences.'.$defaultAppearance)]) }}
                            @endif
                        </x-ui.text>
                        <input type="hidden" name="appearance" value="">
                        @if ($preferencesPilot)
                            <div class="contents" data-preferences-theme-fallback>
                        @endif
                        <div class="account-theme-options">
                            @foreach ($themeOptions as $value => $icon)
                                <label class="account-theme-choice" data-theme-choice="{{ $value }}">
                                    <x-ui.radio class="sr-only" :id="'preferences-appearance-'.$value" name="appearance" :value="$value" :checked="$currentAppearance === $value"
                                        :aria-invalid="$appearanceError ? 'true' : null" />
                                    <span class="account-theme-thumbnail" aria-hidden="true"><span></span><span></span></span>
                                    <span class="account-theme-choice__label">
                                        <x-ui.icon :name="$icon" size="sm" />
                                        {{ __('account.preferences.'.$value) }}
                                        <x-ui.icon name="check" size="sm" class="account-theme-choice__check" />
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @if ($preferencesPilot)
                            </div>
                            <div data-preferences-theme-pilot hidden></div>
                        @endif
                        @if ($appearanceError)
                            <x-ui.field-error for="preferences-appearance">{{ $appearanceError }}</x-ui.field-error>
                        @endif
                    </fieldset>
                </div>

                <div class="account-preferences-actions">
                    <x-ui.button type="submit" form="account-preferences-reset" variant="ghost" size="lg">
                        {{ __('account.preferences.reset') }}
                    </x-ui.button>
                    <x-ui.button type="submit" size="lg">{{ __('account.preferences.save') }}</x-ui.button>
                </div>
            </form>

            <section class="account-device-settings" aria-labelledby="account-device-title" data-account-device hidden>
                <header class="grid gap-field">
                    <x-ui.heading id="account-device-title" level="2" size="label">{{ __('account.preferences.device') }}</x-ui.heading>
                    <x-ui.text tone="muted" size="sm">{{ __('account.preferences.device_scope') }}</x-ui.text>
                </header>
                <div class="account-device-controls">
                    <x-ui.select id="preferences-density" size="lg" aria-label="{{ __('account.preferences.density') }}" data-account-density>
                        <option value="comfortable">{{ __('account.preferences.comfortable') }}</option>
                        <option value="compact">{{ __('account.preferences.compact') }}</option>
                    </x-ui.select>
                    <x-ui.button type="button" variant="outline" size="lg" leading-icon="panel-left" :label="__('account.preferences.sidebar')" aria-pressed="false"
                        data-account-sidebar data-expanded-label="{{ __('account.preferences.sidebar_expanded') }}" data-collapsed-label="{{ __('account.preferences.sidebar_collapsed') }}">
                        <span data-account-sidebar-label>{{ __('account.preferences.sidebar_expanded') }}</span>
                    </x-ui.button>
                </div>
            </section>
        </x-composite.card>
    </div>
</x-pages::account.components.layout>
