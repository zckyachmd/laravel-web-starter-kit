@php
    $initials = \Illuminate\Support\Str::of($account->name)->squish()->explode(' ')->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $profilePilot ??= false;
    $pageAssets = ['resources/css/pages/account/profile.css'];

    if ($profilePilot) {
        $pageAssets[] = 'resources/js/react-users-pilot.js';
    }

    [$verificationTone, $verificationKey] = match (true) {
        $account->hasVerifiedEmail() => ['success', 'account.profile.verified'],
        \Laravel\Fortify\Features::enabled(\Laravel\Fortify\Features::emailVerification()) => ['warning', 'account.profile.unverified'],
        default => ['outline', 'account.profile.verification_not_required'],
    };
@endphp

<x-pages::account.components.layout tab="profile" :page-assets="$pageAssets">
    <div class="grid gap-group" data-account-profile>
        @if ($updated)
            <x-composite.toast density="compact" variant="success" icon="circle-check" position="bottom-right" :duration="5000" :title="__('account.profile.updated')" />
        @endif
        @if (session('status') === 'account-avatar-updated')
            <x-composite.toast density="compact" variant="success" icon="circle-check" position="bottom-right" :duration="5000" :title="__('account.avatar.updated')" />
        @elseif (session('status') === 'account-avatar-removed')
            <x-composite.toast density="compact" variant="success" icon="circle-check" position="bottom-right" :duration="5000" :title="__('account.avatar.removed')" />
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
                        <x-ui.button :href="route($profilePilot && Route::has('account.profile.pilot.edit') ? 'account.profile.pilot.edit' : 'account.profile.edit')" size="lg">
                            {{ __('account.profile.edit') }}
                        </x-ui.button>
                    @endif
                    <x-ui.button :href="route('account.avatar.edit')" variant="outline" size="lg">
                        {{ __('account.avatar.title') }}
                    </x-ui.button>
                </div>
            </div>

            @if ($profilePilot)
                <div id="profile-facts-fallback" class="contents">
            @endif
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
                        <x-ui.badge :variant="$verificationTone">{{ __($verificationKey) }}</x-ui.badge>
                    </dd>
                </div>
            </dl>
            @if ($profilePilot)
                </div>
                <div id="profile-facts-pilot" hidden
                    data-name-label="{{ __('auth-screens.fields.name') }}"
                    data-username-label="{{ __('auth-screens.fields.username') }}"
                    data-username-empty="{{ __('account.profile.not_set') }}"
                    data-email-label="{{ __('auth-screens.fields.email') }}"
                    data-verified-label="{{ __('account.profile.verified') }}"
                    data-unverified-label="{{ __('account.profile.unverified') }}"
                    data-not-required-label="{{ __('account.profile.verification_not_required') }}"></div>
            @endif
        </x-composite.card>
        @if ($managingAvatar)
            <x-pages::account.profile.components.manage-photo :$account :$avatar :$initials />
        @endif
    </div>
</x-pages::account.components.layout>
