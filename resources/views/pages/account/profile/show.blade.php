@php
    $initials = \Illuminate\Support\Str::of($account->name)->squish()->explode(' ')->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

<x-pages::workspace.components.admin-shell :logout-url="route('logout')" :title="__('account.profile.title')" :page-assets="['resources/css/pages/account/profile.css']">
    <div class="mx-auto grid w-full max-w-[58.25rem] gap-section" data-account-profile>
        <header class="grid justify-items-start gap-field text-start">
            <x-ui.heading level="1" size="display" class="account-profile-title">{{ __('account.profile.title') }}</x-ui.heading>
            <x-ui.text tone="muted">{{ __('account.profile.description') }}</x-ui.text>
        </header>

        @if ($updated)
            <x-ui.alert variant="success">{{ __('account.profile.updated') }}</x-ui.alert>
        @endif
        @if (session('status') === 'account-avatar-updated')
            <x-ui.alert variant="success">{{ __('account.avatar.updated') }}</x-ui.alert>
        @elseif (session('status') === 'account-avatar-removed')
            <x-ui.alert variant="success">{{ __('account.avatar.removed') }}</x-ui.alert>
        @endif

        <x-composite.card>
            <div class="flex flex-wrap items-start justify-between gap-group">
                <div class="flex min-w-0 items-center gap-group">
                    <x-ui.avatar :name="$account->name" :src="$avatar" size="lg" data-account-profile-photo>{{ $initials }}</x-ui.avatar>
                    <div class="grid min-w-0 gap-field wrap-anywhere">
                        <x-ui.heading level="2" size="subsection">{{ $account->name }}</x-ui.heading>
                        @if ($account->username)
                            <x-ui.text size="sm" tone="muted">{{ '@'.$account->username }}</x-ui.text>
                        @endif
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-action" data-account-profile-actions>
                    @if (\Illuminate\Support\Facades\Route::has('account.profile.edit'))
                        <x-ui.button :href="route('account.profile.edit')" size="lg">
                            {{ __('account.profile.edit') }}
                        </x-ui.button>
                    @endif
                    <x-ui.button :href="route('account.avatar.edit')" variant="outline" size="lg">
                        {{ __('account.avatar.title') }}
                    </x-ui.button>
                </div>
            </div>

            <dl class="grid gap-group border-t border-border pt-group sm:grid-cols-2">
                <div class="grid min-w-0 gap-field wrap-anywhere">
                    <dt class="text-sm text-muted-foreground">{{ __('auth-screens.fields.name') }}</dt>
                    <dd class="font-medium">{{ $account->name }}</dd>
                </div>
                <div class="grid min-w-0 gap-field wrap-anywhere">
                    <dt class="text-sm text-muted-foreground">{{ __('auth-screens.fields.username') }}</dt>
                    <dd class="font-medium">{{ $account->username ?? __('account.profile.not_set') }}</dd>
                </div>
                <div class="grid min-w-0 gap-field wrap-anywhere sm:col-span-2">
                    <dt class="text-sm text-muted-foreground">{{ __('auth-screens.fields.email') }}</dt>
                    <dd class="flex flex-wrap items-center gap-field">
                        <span class="min-w-0 font-medium wrap-anywhere">{{ $account->email }}</span>
                        @if ($account->hasVerifiedEmail())
                            <x-ui.badge variant="success">{{ __('account.profile.verified') }}</x-ui.badge>
                        @elseif (\Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::emailVerification()))
                            <x-ui.badge variant="warning">{{ __('account.profile.unverified') }}</x-ui.badge>
                        @else
                            <x-ui.badge variant="outline">{{ __('account.profile.verification_not_required') }}</x-ui.badge>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-composite.card>
        @if ($managingAvatar)
            <x-pages::account.profile.components.manage-photo :$account :$avatar :$initials />
        @endif
    </div>
</x-pages::workspace.components.admin-shell>
