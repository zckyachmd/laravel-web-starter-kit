<x-pages::workspace.components.admin-shell :logout-url="route('logout')" :title="__('account.profile.edit')" :page-assets="['resources/css/pages/account/profile.css']">
    <div class="mx-auto grid w-full max-w-[58.25rem] gap-section" data-account-profile>
        <header class="grid justify-items-start gap-field text-start" data-profile-heading>
            <x-ui.button :href="route('account.profile.show')" variant="link" leading-icon="chevron-left">
                {{ __('account.profile.back') }}
            </x-ui.button>
            <x-ui.heading level="1" size="display" class="account-profile-title">{{ __('account.profile.edit') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('account.profile.edit_description') }}</x-ui.text>
        </header>

        <x-composite.card>
            <form action="{{ route('user-profile-information.update') }}" method="post" class="grid gap-group" data-account-profile-edit>
                @csrf
                @method('PUT')

                @if ($errors->any())
                    <x-ui.alert variant="danger">
                        <p>{{ __('account.profile.correct_errors') }}</p>
                        <ul class="list-disc ps-group">
                            @foreach (['name', 'username', 'email', 'current_password'] as $field)
                                @if ($errors->has($field))
                                    <li><a class="underline" href="#profile-{{ $field }}">{{ $errors->first($field) }}</a></li>
                                @endif
                            @endforeach
                        </ul>
                    </x-ui.alert>
                @endif

                <section class="grid gap-field sm:grid-cols-12 sm:gap-group" aria-labelledby="profile-name-group">
                    <x-ui.heading id="profile-name-group" level="2" size="label" class="sm:col-span-4">
                        {{ __('account.profile.name_group') }}
                    </x-ui.heading>
                    <div class="min-w-0 sm:col-span-8">
                        <x-pages::account.profile.components.field name="name" :error="$errors->first('name') ?: null" :initial="$account->name" />
                    </div>
                </section>

                <section class="grid gap-field border-t border-border pt-group sm:grid-cols-12 sm:gap-group" aria-labelledby="profile-sign-in-group">
                    <x-ui.heading id="profile-sign-in-group" level="2" size="label" class="sm:col-span-4">
                        {{ __('account.profile.identity') }}
                    </x-ui.heading>
                    <div class="grid min-w-0 gap-group sm:col-span-8">
                        <x-pages::account.profile.components.field name="username" :error="$errors->first('username') ?: null" :initial="$account->username" />
                        <x-pages::account.profile.components.field name="email" :error="$errors->first('email') ?: null" :initial="$account->email" />
                        @if (\Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::emailVerification()))
                            <x-ui.text size="sm" tone="muted">{{ __('account.profile.email_verification_hint') }}</x-ui.text>
                        @endif
                    </div>
                </section>

                <section class="grid gap-field border-t border-border pt-group sm:grid-cols-12 sm:gap-group" aria-labelledby="profile-confirm-group">
                    <x-ui.heading id="profile-confirm-group" level="2" size="label" class="sm:col-span-4">
                        {{ __('account.profile.confirm_identity') }}
                    </x-ui.heading>
                    <div class="min-w-0 sm:col-span-8">
                        <x-pages::account.profile.components.field name="current_password" :error="$errors->first('current_password') ?: null" :hint="__('account.profile.password_hint')" />
                    </div>
                </section>

                <div class="grid gap-action border-t border-border pt-group sm:flex sm:justify-end" data-profile-actions>
                    <x-ui.button :href="route('account.profile.show')" variant="outline">{{ __('account.profile.cancel') }}</x-ui.button>
                    <x-ui.button type="submit">{{ __('account.profile.save') }}</x-ui.button>
                </div>
            </form>
        </x-composite.card>
    </div>
</x-pages::workspace.components.admin-shell>
