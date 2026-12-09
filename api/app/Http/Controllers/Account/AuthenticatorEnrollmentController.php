<?php

namespace App\Http\Controllers\Account;

use App\Actions\Auth\ManageAuthenticatorEnrollment;
use App\Http\Controllers\Auth\AuthenticationFactorsController;
use App\Models\PendingAuthenticatorEnrollment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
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

        if (config('app.react_workspace') === true) {
            return response()->view('pages.workspace-react');
        }

        $step = $this->step($pending, $request->query->all()['step'] ?? null);

        return $security->page($account, overlay: 'enrollment', wizard: [
            'step' => $step,
            'nonce' => $pending->nonce,
            'secret' => $step === 'app' ? $enrollment->secret($pending) : null,
            'qr' => $step === 'app' ? $this->qr($account, $pending) : null,
            'codes' => $step === 'recovery' ? $enrollment->recoveryCodes($pending) : null,
        ]);
    }

    public function state(Request $request, ManageAuthenticatorEnrollment $enrollment): JsonResponse
    {
        $input = $request->validate(['step' => ['nullable', 'in:app,code,recovery']]);
        $account = $this->account($request);
        $pending = $enrollment->current($account, $request->session()->getId());
        abort_if($pending === null, 404);

        $requested = $input['step'] ?? null;
        $step = $this->step($pending, $requested === 'recovery' ? 'code' : $requested);
        $data = ['step' => $step, 'setup' => $pending->nonce, 'expires_in' => max(0, $pending->expires_at->timestamp - now()->timestamp)];
        $data += match ($step) {
            'app' => ['secret' => $enrollment->secret($pending), 'qr' => base64_encode($this->qr($account, $pending))],
            'recovery' => ['codes' => $enrollment->recoveryCodes($pending)],
            default => [],
        };

        return response()->json(['data' => $data]);
    }

    public function verify(Request $request, ManageAuthenticatorEnrollment $enrollment): RedirectResponse|Response
    {
        $input = $request->validateWithBag('confirmTwoFactorAuthentication', [
            'setup' => ['required', 'uuid'],
            'code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
        ]);
        $enrollment->verify($this->account($request), $request->session()->getId(), $input['setup'], $input['code']);

        return $request->routeIs('api.v1.account.security.authenticator.*')
            ? response()->noContent()
            : to_route('account.security.totp.setup', ['step' => 'recovery'], 303);
    }

    public function activate(Request $request, ManageAuthenticatorEnrollment $enrollment): RedirectResponse|Response
    {
        $json = $request->routeIs('api.v1.account.security.authenticator.*');
        $input = $request->validate([
            'setup' => ['required', 'uuid'],
            'stored' => $json ? ['required', 'boolean:strict', 'accepted'] : ['accepted'],
        ]);
        $enrollment->activate($this->account($request), $request->session()->getId(), $input['setup']);

        $request->session()->flash('status', 'two-factor-authentication-confirmed');

        return $json
            ? response()->noContent()
            : to_route('account.security', status: 303);
    }

    public function cancel(Request $request, ManageAuthenticatorEnrollment $enrollment): RedirectResponse|Response
    {
        $input = $request->validate(['setup' => ['required', 'uuid']]);
        $enrollment->cancel($this->account($request), $request->session()->getId(), $input['setup']);

        return $request->routeIs('api.v1.account.security.authenticator.*')
            ? response()->noContent()
            : to_route('account.security', status: 303);
    }

    /** @return 'app'|'code'|'recovery' */
    private function step(PendingAuthenticatorEnrollment $pending, mixed $requested): string
    {
        return $pending->verified_at ? 'recovery' : ($requested === 'code' ? 'code' : 'app');
    }

    private function qr(User $account, PendingAuthenticatorEnrollment $pending): string
    {
        // Fortify’s renderer reads the model attribute; this is an unsaved copy.
        return (clone $account)->forceFill(['two_factor_secret' => $pending->encrypted_secret])->twoFactorQrCodeSvg();
    }

    private function account(Request $request): User
    {
        $account = $request->user();
        abort_unless($account instanceof User, 403);

        return $account;
    }
}
