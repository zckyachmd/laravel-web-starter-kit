<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisabledPasswordFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $flags = [
            'AUTH_PASSWORD_RESET' => 'false',
            'AUTH_PASSWORD_UPDATE' => 'false',
            'AUTH_PROFILE_UPDATE' => 'false',
        ];
        $previous = $_ENV;
        $_ENV = [...$_ENV, ...$flags];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_disabled_password_and_profile_routes_are_unregistered(): void
    {
        $this->get('/forgot-password')->assertNotFound();
        $this->get('/reset-password/example-token')->assertNotFound();
        $this->post('/forgot-password')->assertNotFound();
        $this->post('/reset-password')->assertNotFound();
        $this->put('/user/password')->assertNotFound();
        $this->put('/user/profile-information')->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('/forgot-password');
    }

    public function test_disabling_profile_writes_keeps_the_read_only_summary(): void
    {
        $this->actingAs(User::factory()->create())->get('/account/profile')->assertOk()
            ->assertDontSee('/account/profile/edit');
        $this->get('/account/profile/edit')->assertNotFound();
        $this->put('/user/profile-information')->assertNotFound();
    }
}
