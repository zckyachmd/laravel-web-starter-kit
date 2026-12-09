<?php

namespace App\Http\Controllers\Account;

use App\Actions\Access\SyncAccessCatalog;
use App\Models\User;
use App\Support\AccountPreferences;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class ProfileShellController
{
    public function __invoke(Request $request): JsonResponse
    {
        $account = $request->user();
        abort_unless($account instanceof User, 401);

        $dashboardUrl = route('dashboard', absolute: false);
        $helpUrl = route('dashboard.help', absolute: false);
        $navigation = [
            ['label' => __('workspace.title'), 'links' => [
                ['url' => $dashboardUrl, 'label' => __('workspace.dashboard'), 'icon' => 'grid'],
            ]],
        ];
        if ($account->exists && $account->can('access-admin') && $account->can(SyncAccessCatalog::USER_DIRECTORY)) {
            $navigation[] = ['label' => __('workspace.administration'), 'links' => [
                ['url' => route('admin.users.index', absolute: false), 'label' => __('workspace.users'), 'icon' => 'users'],
            ]];
        }
        $navigation[] = ['label' => __('workspace.resources'), 'links' => [
            ['url' => $helpUrl, 'label' => __('ui.shell.help'), 'icon' => 'info'],
        ]];

        $name = $account->name ?: __('ui.shell.account');
        $links = [
            ['url' => route('account.profile.show', absolute: false), 'label' => __('account.profile.title'), 'icon' => 'user'],
        ];
        if (Route::has('account.security')) {
            $links[] = ['url' => route('account.security', absolute: false), 'label' => __('account-security.title'), 'icon' => 'shield'];
        }
        if (Route::has('account.preferences.edit')) {
            $links[] = ['url' => route('account.preferences.edit', absolute: false), 'label' => __('account.preferences.title'), 'icon' => 'sliders'];
        }

        return response()->json(['data' => [
            'navigation' => $navigation,
            'commands' => array_merge(...array_map(
                fn (array $group): array => array_map(fn (array $link): array => $link + ['meta' => $group['label']], $group['links']),
                $navigation,
            )),
            'account' => [
                'name' => $name,
                'avatar' => $account->profile?->avatarUrl(absolute: false),
                'initials' => Str::of($name)->squish()->explode(' ')->take(2)
                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''),
                'links' => $links,
                'logout' => Route::has('logout') ? route('logout', absolute: false) : null,
            ],
            'appearance' => [
                'value' => $request->attributes->get('account.theme', 'system'),
                'url' => route('account.preferences.appearance.update', absolute: false),
            ],
            'timezone' => $account->preferences?->timezone ?? AccountPreferences::defaultTimezone(),
            'csrf_token' => csrf_token(),
        ]])->header('Cache-Control', 'no-store, private');
    }
}
