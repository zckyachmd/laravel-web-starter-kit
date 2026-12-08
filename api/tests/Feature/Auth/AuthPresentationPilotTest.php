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
}
