@php
    $fieldMessages = array_intersect_key($errors->getMessages(), array_flip(['name', 'username', 'email', 'current_password']));
    $formMessages = array_diff_key($errors->getMessages(), $fieldMessages);
    $profileEditPilot = request()->routeIs('account.profile.pilot.edit');
    $profileBack = route($profileEditPilot ? 'account.profile.pilot' : 'account.profile.show');
    $pageAssets = ['resources/css/pages/account/profile.css'];
    if ($profileEditPilot) {
        $pageAssets[] = 'resources/js/react-users-pilot.js';
    }
@endphp

<x-pages::account.components.layout :show-navigation="false" :content-title="__('account.profile.edit')" :page-assets="$pageAssets">
    <div class="mx-auto grid w-full max-w-[58.25rem]" data-account-profile data-account-profile-edit-page>
        <header class="grid justify-items-start text-start" data-profile-heading>
            <x-ui.button :href="$profileBack" variant="back">
                {{ __('account.profile.back') }}
            </x-ui.button>
            <x-ui.heading level="1" size="display" class="account-profile-title">{{ __('account.profile.edit') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('account.profile.edit_description') }}</x-ui.text>
        </header>

        <x-composite.card class="account-profile-edit-card">
            <form action="{{ route('user-profile-information.update') }}" method="post" class="grid" data-account-profile-edit>
                @csrf
                @method('PUT')

                <div class="account-profile-fields">
                    @if (count($fieldMessages) > 1 || $formMessages !== [])
                        <x-ui.alert variant="danger">
                            <p>{{ __('account.profile.correct_errors') }}</p>
                            <ul class="list-disc ps-group">
                                @foreach (['name', 'username', 'email', 'current_password'] as $field)
                                    @if ($errors->has($field))
                                        <li><a class="underline" href="#profile-{{ $field }}">{{ $errors->first($field) }}</a></li>
                                    @endif
                                @endforeach
                                @foreach (array_merge(...array_values($formMessages)) as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        </x-ui.alert>
                    @endif

                    <section class="account-profile-group" aria-labelledby="profile-name-group">
                        <div class="account-profile-group-label grid min-w-0 gap-field">
                            <x-ui.heading id="profile-name-group" level="2" size="label">
                                {{ __('account.profile.name_group') }}
                            </x-ui.heading>
                            <x-ui.text size="sm" tone="muted" class="account-profile-desktop-hint">{{ __('account.profile.name_group_hint') }}</x-ui.text>
                        </div>
                        <div class="min-w-0">
                            <x-pages::account.profile.components.field name="name" :react-pilot="$profileEditPilot" :error="$errors->first('name') ?: null" :initial="$account->name" />
                        </div>
                    </section>

                    <section class="account-profile-group account-profile-group--sign-in" aria-labelledby="profile-sign-in-group">
                        <div class="account-profile-group-label grid min-w-0 gap-field">
                            <x-ui.heading id="profile-sign-in-group" level="2" size="label">
                                {{ __('account.profile.identity') }}
                            </x-ui.heading>
                            <x-ui.text size="sm" tone="muted" class="account-profile-desktop-hint">{{ __('account.profile.identity_hint') }}</x-ui.text>
                        </div>
                        <div class="account-profile-sign-in-fields grid min-w-0">
                            <x-pages::account.profile.components.field name="username" :react-pilot="$profileEditPilot" :error="$errors->first('username') ?: null" :initial="$account->username"
                                :hint="__('account.profile.username_hint')" desktop-hint />
                            <x-pages::account.profile.components.field name="email" :error="$errors->first('email') ?: null" :initial="$account->email"
                                :hint="\Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::emailVerification()) ? __('account.profile.email_verification_hint') : __('account.profile.email_hint')" />
                        </div>
                    </section>

                    <section class="account-profile-group account-profile-group--confirm" aria-labelledby="profile-confirm-group">
                        <x-ui.heading id="profile-confirm-group" level="2" size="label">
                            {{ __('account.profile.confirm_identity') }}
                        </x-ui.heading>
                        <div class="min-w-0">
                            <x-pages::account.profile.components.field name="current_password" :error="$errors->first('current_password') ?: null" :hint="__('account.profile.password_hint')" />
                        </div>
                    </section>
                </div>

                <div class="grid gap-action sm:flex sm:justify-end" data-profile-actions>
                    <x-ui.button :href="$profileBack" variant="outline" size="lg">{{ __('account.profile.cancel_edit') }}</x-ui.button>
                    <x-ui.button type="submit" size="lg">{{ __('account.profile.save') }}</x-ui.button>
                </div>
            </form>
        </x-composite.card>
    </div>
</x-pages::account.components.layout>
