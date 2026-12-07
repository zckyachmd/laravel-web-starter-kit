<x-pages::workspace.components.admin-shell :logout-url="route('logout')" :title="__('account.profile.edit')">
    <div class="grid w-full max-w-3xl gap-section" data-account-profile>
        <header class="app-shell-page-heading">
            <x-ui.heading level="1" size="display">{{ __('account.profile.edit') }}</x-ui.heading>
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

                <fieldset class="grid min-w-0 gap-group">
                    <legend class="mb-field font-semibold">{{ __('account.profile.identity') }}</legend>
                    <x-pages::account.profile.components.field name="name" :initial="$account->name" />
                    <div class="grid gap-group sm:grid-cols-2">
                        <x-pages::account.profile.components.field name="username" :initial="$account->username" />
                        <x-pages::account.profile.components.field name="email" :initial="$account->email" />
                    </div>
                    @if (\Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::emailVerification()))
                        <x-ui.text size="sm" tone="muted">{{ __('account.profile.email_verification_hint') }}</x-ui.text>
                    @endif
                </fieldset>

                <fieldset class="grid min-w-0 gap-field border-t border-border pt-group">
                    <legend class="sr-only">{{ __('account.profile.confirm_identity') }}</legend>
                    <x-pages::account.profile.components.field name="current_password" :hint="__('account.profile.password_hint')" />
                </fieldset>

                <div class="flex flex-wrap justify-end gap-action border-t border-border pt-group">
                    <x-ui.button :href="route('account.profile.show')" variant="outline">{{ __('account.profile.cancel') }}</x-ui.button>
                    <x-ui.button type="submit">{{ __('account.profile.save') }}</x-ui.button>
                </div>
            </form>
        </x-composite.card>
    </div>
</x-pages::workspace.components.admin-shell>
