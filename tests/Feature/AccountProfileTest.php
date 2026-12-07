<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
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

    public function test_fortify_rejects_a_wrong_password_and_saves_with_the_current_password(): void
    {
        $account = User::factory()->create(['password' => 'test current password']);
        $edit = route('account.profile.edit');
        $write = route('user-profile-information.update');

        $this->actingAs($account)->get($edit)->assertOk()
            ->assertSee($write)
            ->assertSee('autocomplete="current-password"', false);

        $input = [
            '_method' => 'PUT',
            'name' => 'Updated Identity',
            'username' => ' UPDATED-PROFILE ',
            'email' => $account->email,
        ];

        $this->from($edit)->post($write, $input + ['current_password' => 'incorrect profile password'])
            ->assertRedirect($edit)
            ->assertSessionHasErrors('current_password')
            ->assertSessionHasInput('name', 'Updated Identity')
            ->assertSessionMissing('_old_input.current_password');
        $this->assertNotSame('Updated Identity', $account->fresh()->name);

        $this->from($edit)->post($write, $input + ['current_password' => 'test current password'])
            ->assertRedirect($edit)
            ->assertSessionHas('status', Fortify::PROFILE_INFORMATION_UPDATED);
        $this->assertSame('Updated Identity', $account->fresh()->name);
        $this->assertSame('updated-profile', $account->fresh()->username);
        $this->assertSame(0, $account->fresh()->auth_version);
        $this->assertAuthenticatedAs($account);
    }

    public function test_the_edit_view_renders_flashed_errors_and_safe_input_without_a_password_value(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag([
            'current_password' => [__('auth.password')],
        ]));

        $this->actingAs(User::factory()->create())->withSession([
            'errors' => $errors,
            '_old_input' => ['name' => 'Updated Identity', 'current_password' => 'synthetic-view-secret'],
        ])->get(route('account.profile.edit'))->assertOk()
            ->assertSee('Updated Identity')
            ->assertSee(__('auth.password'))
            ->assertSee('href="#profile-current_password"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="profile-current_password-error"', false)
            ->assertDontSee('synthetic-view-secret');
    }

    public function test_a_success_flash_at_the_edit_route_redirects_to_the_profile_summary(): void
    {
        $this->actingAs(User::factory()->create())->withSession([
            'status' => Fortify::PROFILE_INFORMATION_UPDATED,
        ])->get(route('account.profile.edit'))
            ->assertRedirectToRoute('account.profile.show')
            ->assertSessionHas('status', Fortify::PROFILE_INFORMATION_UPDATED);
    }

    public function test_the_read_only_summary_displays_the_success_flash(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Updated Identity']))->withSession([
            'status' => Fortify::PROFILE_INFORMATION_UPDATED,
        ])->get(route('account.profile.show'))->assertOk()
            ->assertSee('Updated Identity')
            ->assertSee(__('account.profile.updated'))
            ->assertDontSee('data-account-profile-edit', false);
    }
}
