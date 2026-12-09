<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ConfirmPasswordReactTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'AUTH_PASSKEYS' => 'true', 'AUTH_EMAIL_VERIFICATION' => 'false'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_native_confirmation_still_owns_validation_and_the_intended_redirect(): void
    {
        $this->withoutVite();
        $confirm = route('password.confirm', absolute: false);
        $this->get($confirm)->assertRedirectToRoute('login');

        config(['app.react_workspace' => true]);
        $password = 'fixture-native-confirmation';
        $account = User::factory()->create(['password' => $password]);
        $account->preferences()->create(['locale' => 'id']);

        $this->actingAs($account)->get('/account/security')->assertRedirectToRoute('password.confirm');
        $response = $this->get($confirm)->assertOk()
            ->assertSee('data-auth-confirm-password-react', false)
            ->assertSee('data-auth-confirm-password-fallback', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('name="_token"', false)
            ->assertDontSee($password);
        preg_match('~<script type="application/json" id="confirm-password-page-data">(.*?)</script>~s', $response->getContent(), $handoff);
        $this->assertSame([
            'label' => __('auth-screens.fields.password', [], 'id'),
            'submit' => __('auth-screens.screens.confirm-password.action', [], 'id'),
            'error' => null,
            'language' => 'id',
            'passkeyEnabled' => false,
            'action' => route('password.confirm.store'),
            'csrf' => session()->token(),
            'errors' => [],
            'errorHeading' => __('auth-screens.messages.form_error', [], 'id'),
        ], json_decode($handoff[1], true, flags: JSON_THROW_ON_ERROR));
        $this->from($confirm)->post($confirm, ['password' => 'fixture-incorrect'])->assertRedirect($confirm)
            ->assertSessionHasErrors(['password' => 'Kata sandi tidak cocok. Coba lagi.']);
        $this->post($confirm, ['password' => $password])->assertRedirect('/account/security');
        $this->getJson('/user/confirmed-password-status')->assertExactJson(['confirmed' => true]);
    }

    public function test_the_confirm_view_encodes_form_and_field_errors_as_separate_plain_text(): void
    {
        $this->withoutVite();
        $message = 'Try confirmation again. </script><p>Text only.</p>';
        $errors = (new ViewErrorBag)->put('default', new MessageBag([
            'confirmation' => [$message],
            'password' => ['Incorrect password.'],
        ]));

        $this->withSession([]);
        $markup = (string) $this->view('pages.auth.confirm-password', [
            'errors' => $errors,
            'backLink' => ['url' => route('dashboard'), 'label' => __('auth-screens.links.cancel')],
            'action' => route('password.confirm.store'),
            'passkeyConfirmation' => false,
        ]);

        $this->assertStringContainsString(e($message), $markup);
        $this->assertStringNotContainsString($message, $markup);
        preg_match('~<script type="application/json" id="confirm-password-page-data">(.*?)</script>~s', $markup, $handoff);
        $this->assertArrayHasKey(1, $handoff);
        $data = json_decode($handoff[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([$message], $data['errors']);
        $this->assertSame('Incorrect password.', $data['error']);
    }

    public function test_fortify_passkey_controls_remain_origin_gated_and_rollback_keeps_blade(): void
    {
        $this->withoutVite();
        config(['app.react_workspace' => true, 'passkeys.allowed_origins' => ['http://localhost']]);
        $account = User::factory()->create();
        $account->preferences()->create(['locale' => 'en']);
        $account->passkeys()->create(['name' => 'Fixture device', 'credential_id' => 'Zml4dHVyZQ', 'credential' => []]);
        $confirm = route('password.confirm', absolute: false);
        $this->actingAs($account)->get('http://localhost'.$confirm)->assertOk()
            ->assertSee('Verify your identity')
            ->assertSee('Use a passkey')
            ->assertSee('data-passkey-confirmation-error', false)
            ->assertSee(route('passkey.confirm-options'))
            ->assertSee(route('password.confirm.store'));
        $this->get('http://localhost:8277'.$confirm)->assertOk()
            ->assertDontSee('data-passkey-form', false)
            ->assertSee(route('password.confirm.store'));

        config(['app.react_workspace' => false]);
        $this->get('http://localhost'.$confirm)->assertOk()
            ->assertDontSee('data-auth-confirm-password-react', false)
            ->assertDontSee('confirm-password-page-data', false)
            ->assertDontSee('data-passkey-confirmation-error', false)
            ->assertSee('Use a passkey')
            ->assertSee('name="password"', false);
    }
}
