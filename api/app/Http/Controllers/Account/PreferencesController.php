<?php

namespace App\Http\Controllers\Account;

use App\Models\User;
use App\Support\AccountPreferences;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PreferencesController
{
    public function json(Request $request): JsonResponse
    {
        $preference = $this->account($request)->preferences;

        return response()->json(['data' => [
            'appearance' => $preference?->appearance,
            'locale' => $preference?->locale,
            'timezone' => $preference?->timezone,
            'defaults' => [
                'appearance' => AccountPreferences::defaultAppearance(),
                'locale' => $request->attributes->get('account.default_locale', 'en'),
                'timezone' => AccountPreferences::defaultTimezone(),
            ],
            'timezones' => AccountPreferences::timezones(),
        ]]);
    }

    public function edit(Request $request): View
    {
        $preference = $this->account($request)->preferences;
        $defaultTimezone = AccountPreferences::defaultTimezone();
        $timezones = AccountPreferences::timezones();

        return view('pages.account.preferences.edit', [
            'preference' => $preference,
            'timezones' => $timezones,
            'timezone' => in_array($preference?->timezone, $timezones, true) ? $preference->timezone : $defaultTimezone,
            'defaultTimezone' => $defaultTimezone,
            'defaultAppearance' => AccountPreferences::defaultAppearance(),
            'defaultLocale' => $request->attributes->get('account.default_locale', 'en'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $values = $request->validate($this->rules(), $this->validationMessages());

        $this->save($this->account($request), $values);

        return redirect()->route('account.preferences.edit')->with('status', 'account-preferences-updated');
    }

    public function updateJson(Request $request): Response|JsonResponse
    {
        abort_unless($request->isJson(), 415);

        try {
            $input = Validator::make(['preferences' => $request->json()->all()], [
                'preferences' => ['array:appearance,locale,timezone'],
            ])->validate()['preferences'];
            $values = Validator::make($input, $this->rules(), $this->validationMessages())->validate();
        } catch (ValidationException $error) {
            return response()->json(['code' => 'validation_failed', 'errors' => $error->errors()], 422);
        }

        $this->save($this->account($request), $values);

        return response()->noContent();
    }

    private function rules(): array
    {
        return [
            'appearance' => ['present', 'nullable', 'string', Rule::in(AccountPreferences::APPEARANCES)],
            'locale' => ['present', 'nullable', 'string', Rule::in(AccountPreferences::LOCALES)],
            'timezone' => ['present', 'nullable', 'string', Rule::in(AccountPreferences::timezones())],
        ];
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->save($this->account($request), ['appearance' => null, 'locale' => null, 'timezone' => null]);

        return redirect()->route('account.preferences.edit')->with('status', 'account-preferences-reset');
    }

    public function updateAppearance(Request $request): Response
    {
        $values = $request->validate([
            'appearance' => ['required', 'string', Rule::in(AccountPreferences::APPEARANCES)],
        ]);

        $this->save($this->account($request), $values);

        return response()->noContent();
    }

    /** @return array<string, string> */
    private function validationMessages(): array
    {
        return [
            'appearance.in' => __('account.preferences.invalid_appearance'),
            'locale.in' => __('account.preferences.invalid_locale'),
            'timezone.in' => __('account.preferences.invalid_timezone'),
        ];
    }

    /** @param array<string, string|null> $values */
    private function save(User $account, array $values): void
    {
        DB::transaction(function () use ($account, $values): void {
            // Serialize creation and field-level updates to the optional one-to-one record.
            $current = $account->lockCurrentCredentials();
            abort_unless($current instanceof User, 403);

            $preference = $current->preferences()->firstOrNew();
            $preference->fill($values);

            if ($preference->exists || array_filter($values) !== []) {
                $preference->save();
            }
        });
    }

    private function account(Request $request): User
    {
        $account = $request->user();
        abort_unless($account instanceof User, 401);

        return $account;
    }
}
