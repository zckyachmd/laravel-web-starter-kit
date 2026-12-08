<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class AuthPresentationPilotTest extends TestCase
{
    public function test_login_remains_server_rendered_with_the_pilot_off_and_on(): void
    {
        $this->withoutVite();
        $title = __('auth-screens.screens.login.title');
        $description = __('auth-screens.screens.login.description');

        config(['app.auth_presentation_pilot' => false]);

        $this->get('/login')
            ->assertOk()
            ->assertSeeText($title)
            ->assertSeeText($description)
            ->assertDontSee('data-auth-intro', false);

        config(['app.auth_presentation_pilot' => true]);

        $this->get('/login')
            ->assertOk()
            ->assertSeeText($title)
            ->assertSeeText($description)
            ->assertSee('id="auth-title"', false)
            ->assertSee('data-auth-intro', false)
            ->assertSee('aria-labelledby="auth-title"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_login_identity_field_has_a_native_fallback_and_does_not_move_password(): void
    {
        $this->withoutVite();
        config(['app.auth_fields_pilot' => false]);

        $this->get('/login')->assertOk()
            ->assertDontSee('data-auth-text-field', false)
            ->assertDontSee('data-auth-submit', false);

        config(['app.auth_fields_pilot' => true]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('data-auth-text-field="login"', false)
            ->assertSee('data-auth-submit-fallback', false)
            ->assertSee('<div data-auth-submit hidden></div>', false)
            ->assertSee('data-auth-field-fallback', false)
            ->assertSee('name="login"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('data-ui-password-control', false)
            ->assertDontSee('data-auth-text-field="password"', false);
    }
}
