<?php

namespace App\Http\Controllers\Account;

use App\Actions\Auth\ManageAuthenticatorEnrollment;
use App\Http\Controllers\Auth\AuthenticationFactorsController;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthenticatorEnrollmentController
{
    public function begin(Request $request, ManageAuthenticatorEnrollment $enrollment): RedirectResponse
    {
        $enrollment->start($this->account($request), $request->session()->getId());

        return to_route('account.security.totp.setup', status: 303);
    }

    public function show(Request $request, ManageAuthenticatorEnrollment $enrollment, AuthenticationFactorsController $security): Response|RedirectResponse
    {
        $account = $this->account($request);
        $pending = $enrollment->current($account, $request->session()->getId());
        if (! $pending) {
            return to_route('account.security');
        }

        $requested = $request->query->all()['step'] ?? 'app';
        $step = $pending->verified_at ? 'recovery' : (in_array($requested, ['app', 'manual', 'large', 'code'], true) ? $requested : 'app');
        $secret = $step === 'manual' ? $enrollment->secret($pending) : null;
        $qr = null;
        if (in_array($step, ['app', 'large'], true)) {
            // Fortify’s renderer reads the model attribute; this is an unsaved copy.
            $qr = (clone $account)->forceFill(['two_factor_secret' => $pending->encrypted_secret])->twoFactorQrCodeSvg();
        }

        return $security->page($account, overlay: 'enrollment', wizard: [
            'step' => $step,
            'nonce' => $pending->nonce,
            'secret' => $secret,
            'qr' => $qr,
            'codes' => $step === 'recovery' ? $enrollment->recoveryCodes($pending) : null,
        ]);
    }

    public function verify(Request $request, ManageAuthenticatorEnrollment $enrollment): RedirectResponse
    {
        $input = $request->validateWithBag('confirmTwoFactorAuthentication', [
            'setup' => ['required', 'uuid'],
            'code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
        ]);
        $enrollment->verify($this->account($request), $request->session()->getId(), $input['setup'], $input['code']);

        return to_route('account.security.totp.setup', ['step' => 'recovery'], 303);
    }

    public function activate(Request $request, ManageAuthenticatorEnrollment $enrollment): RedirectResponse
    {
        $input = $request->validate([
            'setup' => ['required', 'uuid'],
            'stored' => ['accepted'],
        ]);
        $enrollment->activate($this->account($request), $request->session()->getId(), $input['setup']);

        return to_route('account.security', status: 303)->with('status', 'two-factor-authentication-confirmed');
    }

    public function cancel(Request $request, ManageAuthenticatorEnrollment $enrollment): RedirectResponse
    {
        $input = $request->validate(['setup' => ['required', 'uuid']]);
        $enrollment->cancel($this->account($request), $request->session()->getId(), $input['setup']);

        return to_route('account.security', status: 303);
    }

    private function account(Request $request): User
    {
        $account = $request->user();
        abort_unless($account instanceof User, 403);

        return $account;
    }
}
