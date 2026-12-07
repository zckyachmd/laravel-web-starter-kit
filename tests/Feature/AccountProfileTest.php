<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Fortify;
use Tests\TestCase;

class AccountProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_pages_require_authentication_and_the_summary_starts_read_only(): void
    {
        $summary = route('account.profile.show');
        $edit = route('account.profile.edit');

        $this->get($summary)->assertRedirectToRoute('login');
        $this->get($edit)->assertRedirectToRoute('login');
        $this->put(route('user-profile-information.update'))->assertRedirectToRoute('login');

        $account = User::factory()->create(['name' => 'My Profile', 'username' => 'my-profile']);
        $other = User::factory()->create(['name' => 'Unrelated Account']);

        $this->actingAs($account)->get($summary.'?user_id='.$other->id)
            ->assertOk()
            ->assertSee('My Profile')
            ->assertSee(__('account.profile.verified'))
            ->assertSee($edit)
            ->assertDontSee('Unrelated Account')
            ->assertDontSee('data-account-profile-edit', false);
        $this->get(route('dashboard'))->assertOk()->assertSee($summary);
    }

    public function test_fortify_profile_save_preserves_the_session_and_returns_to_the_summary(): void
    {
        $account = User::factory()->create(['password' => 'test current password']);
        $edit = route('account.profile.edit');
        $write = route('user-profile-information.update');

        $this->actingAs($account)->get($edit)->assertOk()
            ->assertSee($write)
            ->assertSee('autocomplete="current-password"', false);

        $input = [
            'name' => 'Updated Identity',
            'username' => ' UPDATED-PROFILE ',
            'email' => $account->email,
        ];

        $this->from($edit)->put($write, $input + ['current_password' => 'incorrect profile password'])
            ->assertRedirect($edit)
            ->assertSessionHasErrors('current_password')
            ->assertSessionMissing('_old_input.current_password');
        $this->assertNotSame('Updated Identity', $account->fresh()->name);
        $this->get($edit)->assertOk()
            ->assertSee('Updated Identity')
            ->assertSee('id="profile-current_password-error"', false)
            ->assertDontSee('incorrect profile password');

        $this->from($edit)->put($write, $input + ['current_password' => 'test current password'])
            ->assertRedirect($edit)
            ->assertSessionHas('status', Fortify::PROFILE_INFORMATION_UPDATED);
        $this->get($edit)->assertRedirectToRoute('account.profile.show');
        $this->get(route('account.profile.show'))->assertOk()
            ->assertSee('Updated Identity')
            ->assertSee(__('account.profile.updated'));
        $this->assertSame('updated-profile', $account->fresh()->username);
        $this->assertSame(0, $account->fresh()->auth_version);
        $this->assertAuthenticatedAs($account);
    }
}
