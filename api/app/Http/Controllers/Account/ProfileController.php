<?php

namespace App\Http\Controllers\Account;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Fortify;

class ProfileController
{
    public function show(Request $request): View
    {
        $account = $this->account($request);
        $managingAvatar = $request->routeIs('account.avatar.edit');

        return view('pages.account.profile.show', [
            'account' => $account,
            'avatar' => $account->load('profile')->profile?->avatarUrl(),
            'managingAvatar' => $managingAvatar,
            'profilePilot' => $request->routeIs('account.profile.pilot'),
            'updated' => $request->session()->get('status') === Fortify::PROFILE_INFORMATION_UPDATED,
        ]);
    }

    public function edit(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('status') === Fortify::PROFILE_INFORMATION_UPDATED) {
            $request->session()->keep('status');

            return redirect()->route('account.profile.show');
        }

        return view('pages.account.profile.edit', ['account' => $this->account($request)]);
    }

    private function account(Request $request): User
    {
        $account = $request->user();
        abort_unless($account instanceof User, 401);

        return $account;
    }
}
