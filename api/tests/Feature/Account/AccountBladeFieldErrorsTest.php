<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountBladeFieldErrorsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'isolated fallback test password';

    public function test_single_profile_and_password_errors_stay_below_their_fields(): void
    {
        $owner = User::factory()->create(['password' => self::PASSWORD]);
        $this->actingAs($owner);

        $profile = route('account.profile.edit');
        $this->from($profile)->put(route('user-profile-information.update'), [
            'name' => $owner->name,
            'username' => $owner->username,
            'email' => $owner->email,
            'current_password' => 'wrong fixture password',
        ])->assertRedirect($profile)->assertSessionHasErrors('current_password');
        $this->retainSession();
        $this->get($profile)->assertOk()
            ->assertDontSee('id="workspace-app"', false)
            ->assertDontSee(__('account.profile.correct_errors'))
            ->assertSee('aria-describedby="profile-current_password-hint profile-current_password-error', false)
            ->assertSeeInOrder(['name="current_password"', 'id="profile-current_password-error"', 'id="profile-current_password-hint"'], false)
            ->assertSee('class="ui-field-error"', false);

        $password = route('account.password.edit');
        $this->from($password)->put(route('user-password.update'), [
            'current_password' => self::PASSWORD,
            'password' => 'isolated replacement test password',
            'password_confirmation' => 'a different synthetic password',
        ])->assertRedirect($password)->assertSessionHasErrors('password');
        $this->retainSession();
        $this->get($password)->assertOk()
            ->assertDontSee('id="workspace-app"', false)
            ->assertDontSee(__('auth-screens.messages.form_error'))
            ->assertSee(__('passwords.confirmation_mismatch'))
            ->assertSee('aria-describedby="auth-new_password-hint auth-new_password-error', false)
            ->assertSeeInOrder(['name="password"', 'id="auth-new_password-error"', 'id="auth-new_password-hint"'], false)
            ->assertSee('class="ui-field-error"', false);
    }

    public function test_preferences_keep_an_inline_message_for_each_invalid_control_and_summarize_multiple_fields(): void
    {
        $edit = route('account.preferences.edit');
        $update = route('account.preferences.update');
        $this->actingAs(User::factory()->create())->from($edit)->put($update, ['appearance' => '', 'locale' => '', 'timezone' => 'invalid-fixture'])
            ->assertRedirect($edit)->assertSessionHasErrors('timezone');
        $this->retainSession();

        $this->get($edit)->assertOk()
            ->assertDontSee('id="workspace-app"', false)
            ->assertDontSee(__('account.profile.correct_errors'))
            ->assertSee(__('account.preferences.invalid_timezone'))
            ->assertSee('aria-describedby="preferences-timezone-clock preferences-timezone-error"', false)
            ->assertSeeInOrder(['id="preferences-timezone"', 'id="preferences-timezone-error"', 'id="preferences-timezone-clock"'], false);

        $this->from($edit)->put($update, ['appearance' => 'invalid-fixture', 'locale' => 'invalid-fixture', 'timezone' => ''])
            ->assertRedirect($edit)->assertSessionHasErrors(['appearance', 'locale']);
        $this->retainSession();
        $this->get($edit)->assertOk()
            ->assertSee(__('account.profile.correct_errors'))
            ->assertSee('id="preferences-locale-error"', false)
            ->assertSee('aria-describedby="preferences-appearance-hint preferences-appearance-error"', false)
            ->assertSee('id="preferences-appearance-error"', false);
    }

    private function retainSession(): void
    {
        // Carry the session error bag into the next simulated browser request.
        $session = app('session.store');
        $this->withCookie($session->getName(), $session->getId())->withCredentials();
    }
}
