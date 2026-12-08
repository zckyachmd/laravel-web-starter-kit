<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class AuthPreviewTest extends TestCase
{
    public function test_all_auth_screens_render_in_both_languages_without_a_credential_form(): void
    {
        $screens = ['login', 'register', 'forgot-password', 'forgot-sent', 'reset-password', 'verify-email', 'confirm-password', 'two-factor', 'recovery-code', 'passkey'];

        foreach (['id', 'en'] as $locale) {
            $this->get('/__dev/auth/index?lang='.$locale)->assertOk();

            foreach ($screens as $screen) {
                $this->get('/__dev/auth/'.$screen.'?lang='.$locale)
                    ->assertOk()
                    ->assertHeader('Content-Language', $locale)
                    ->assertSee(__('auth-screens.screens.'.$screen.'.title', [], $locale))
                    ->assertDontSee('<form', false)
                    ->assertDontSee('name="password"', false);
            }
        }

        $this->post('/__dev/auth/login')->assertStatus(405);
    }

    public function test_passkey_preview_stays_local_and_has_a_no_js_feedback_path(): void
    {
        $this->get('/__dev/auth/login?lang=id&theme=dark')
            ->assertOk()
            ->assertSee(e(route('dev.auth', ['screen' => 'passkey', 'lang' => 'id', 'theme' => 'dark'])), false);

        $this->get('/__dev/auth/passkey?lang=id&theme=dark&state=unavailable')
            ->assertOk()
            ->assertSee(__('auth-screens.feedback.unavailable', [], 'id'))
            ->assertDontSee('data-passkey-form', false);
    }

    public function test_social_options_show_local_unavailability_without_oauth(): void
    {
        $this->get('/__dev/auth/login?lang=id')
            ->assertOk()
            ->assertSee('Google')
            ->assertSee('Apple')
            ->assertDontSee('accounts.google.com');

        $this->get('/__dev/auth/login?lang=id&theme=dark&state=google')
            ->assertOk()
            ->assertSee('data-theme="dark"', false)
            ->assertSee(__('auth-screens.feedback.google', [], 'id'))
            ->assertDontSee('Location:');
    }

    public function test_auth_preview_is_not_available_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->get('/__dev/auth/login')->assertNotFound();
    }
}
