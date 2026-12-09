<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class ReactEntryTest extends TestCase
{
    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'AUTH_REGISTRATION' => 'true', 'AUTH_PASSKEYS' => 'true', 'AUTH_PASSWORD_RESET' => 'true'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_the_canonical_entry_routes_keep_native_forms_and_rollback(): void
    {
        $this->withoutVite();

        config(['app.react_workspace' => true]);
        $login = $this->get('/login?lang=id')->assertOk()
            ->assertSee('data-auth-entry="login"', false)
            ->assertSee('data-auth-entry-fallback', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee(route('password.request'))
            ->assertSee(route('register'))
            ->assertSee(route('login.passkey'));
        $register = $this->get('/register?lang=en')->assertOk()
            ->assertSee('data-auth-entry="register"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('autocomplete="new-password"', false);
        foreach ([['login', $login, 'id', ['login', 'password']], ['register', $register, 'en',
            ['name', 'username', 'email', 'new_password', 'password_confirmation']]] as [$screen, $response, $lang, $fields]) {
            preg_match('~<script type="application/json" id="auth-entry-data">(.+?)</script>~s', (string) $response->getContent(), $matches);
            $this->assertArrayHasKey(1, $matches);
            $data = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame([
                'screen', 'language', 'fields', 'rememberLabel', 'submitLabel', 'action', 'csrf', 'status',
                'errors', 'errorHeading', 'passkey', 'navigation',
            ], array_keys($data));
            $this->assertSame($screen, $data['screen']);
            $this->assertSame($lang, $data['language']);
            $this->assertSame(route($screen.'.store'), $data['action']);
            $this->assertNotEmpty($data['csrf']);
            $this->assertNull($data['status']);
            $this->assertSame([], $data['errors']);
            $this->assertSame($screen === 'login' ? route('login.passkey') : null, $data['passkey']['url'] ?? null);
            $this->assertSame(route($screen === 'login' ? 'register' : 'login'), $data['navigation']['url']);
            $this->assertSame($fields, array_keys($data['fields']));
            $this->assertSame(__("auth-screens.screens.$screen.action", [], $lang), $data['submitLabel']);
            foreach ($data['fields'] as $field => $entry) {
                $this->assertSame(__('auth-screens.fields.'.$field, [], $lang), $entry['label']);
                $this->assertNull($entry['value']);
            }
        }

        $this->get('/forgot-password')->assertOk()->assertDontSee('data-auth-entry=', false)->assertDontSee('auth-entry-data');
        $this->get('/__dev/auth/login')->assertOk()->assertDontSee('data-auth-entry=', false);

        config(['app.react_workspace' => false]);
        $this->get('/login')->assertOk()
            ->assertDontSee('data-auth-entry=', false)
            ->assertDontSee('auth-entry-data')
            ->assertSee('name="_token"', false)
            ->assertSee('name="login"', false)
            ->assertSee('name="password"', false);
        $this->get('/register')->assertOk()
            ->assertDontSee('data-auth-entry=', false)
            ->assertDontSee('auth-entry-data')
            ->assertSee('name="_token"', false)
            ->assertSee('name="password_confirmation"', false);
    }
}
