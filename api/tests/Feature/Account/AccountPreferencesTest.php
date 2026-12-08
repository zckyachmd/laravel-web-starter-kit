<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_preferences_require_authentication_and_only_change_the_current_account(): void
    {
        $edit = route('account.preferences.edit');
        $update = route('account.preferences.update');
        $reset = route('account.preferences.reset');
        $quick = route('account.preferences.appearance.update');
        $this->get($edit)->assertRedirectToRoute('login');
        $this->put($update)->assertRedirectToRoute('login');
        $this->delete($reset)->assertRedirectToRoute('login');
        $this->patchJson($quick, ['appearance' => 'dark'])->assertUnauthorized();

        $account = User::factory()->create();
        $other = User::factory()->create();
        $other->preferences()->create(['appearance' => 'light', 'locale' => 'en', 'timezone' => 'UTC']);

        $this->actingAs($account)->withSession(['ui.locale' => 'en'])
            ->get($edit.'?lang=en')->assertOk()->assertSee('data-account-preferences-form', false)
            ->assertSee(route('account.security'));
        $this->get(route('account.security'))->assertOk()->assertSee(route('account.password.edit'))
            ->assertDontSee('data-account-totp', false);
        $this->assertNull($account->preferences()->first());

        $input = ['appearance' => 'dark', 'locale' => 'id', 'timezone' => 'Asia/Jakarta'];
        $this->from($edit)->put($update, $input + ['user_id' => $other->id, 'density' => 'compact'])
            ->assertRedirect($edit)->assertSessionHas('status', 'account-preferences-updated');
        $this->assertDatabaseHas('user_preferences', ['user_id' => $account->id] + $input);
        $this->assertDatabaseHas('user_preferences', ['user_id' => $other->id, 'appearance' => 'light', 'locale' => 'en', 'timezone' => 'UTC']);

        $this->get($edit.'?lang=en')->assertOk()->assertHeader('Content-Language', 'id')
            ->assertSee('data-theme="dark"', false)->assertSee('Waktu saat ini di Asia/Jakarta');
        $this->get(route('dashboard'))->assertOk()->assertHeader('Content-Language', 'id')->assertSee('data-theme="dark"', false);

        $this->patchJson($quick, ['appearance' => 'light', 'locale' => 'en'])->assertNoContent();
        $this->assertDatabaseHas('user_preferences', ['user_id' => $account->id, 'appearance' => 'light', 'locale' => 'id', 'timezone' => 'Asia/Jakarta']);
        $this->assertSame('en', session('ui.locale'));
    }

    public function test_inherit_uses_app_defaults_whereas_explicit_system_does_not(): void
    {
        config(['app.appearance' => 'dark', 'app.timezone' => 'Europe/London']);
        $account = User::factory()->create();
        $edit = route('account.preferences.edit');
        $update = route('account.preferences.update');
        $reset = route('account.preferences.reset');

        $this->actingAs($account)->get($edit)->assertOk()
            ->assertSee('data-theme="dark"', false)->assertSee('Europe/London');

        $inherits = ['appearance' => null, 'locale' => null, 'timezone' => null];
        $this->put($update, $inherits)->assertRedirect($edit);
        $this->assertNull($account->preferences()->first());

        $this->put($update, ['appearance' => 'system', 'locale' => 'en', 'timezone' => 'UTC'])->assertRedirect($edit);
        $this->get($edit)->assertOk()->assertSee('data-theme="system"', false);
        $this->delete($reset)->assertRedirect($edit)->assertSessionHas('status', 'account-preferences-reset');
        $this->assertDatabaseHas('user_preferences', ['user_id' => $account->id] + $inherits);
        $this->get($edit)->assertOk()->assertSee('data-theme="dark"', false);
    }

    public function test_invalid_values_are_rejected_without_partial_saves(): void
    {
        $account = User::factory()->create();
        $edit = route('account.preferences.edit');
        $update = route('account.preferences.update');

        $this->actingAs($account)->from($edit)
            ->put($update, ['appearance' => 'custom', 'locale' => 'fr', 'timezone' => '+0700'])
            ->assertRedirect($edit)->assertSessionHasErrors(['appearance', 'locale', 'timezone']);
        $this->assertNull($account->preferences()->first());
        $this->patchJson(route('account.preferences.appearance.update'), ['appearance' => ['light']])->assertUnprocessable();
    }
}
