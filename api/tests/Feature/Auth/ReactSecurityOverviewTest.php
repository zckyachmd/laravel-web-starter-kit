<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Fortify;
use Tests\TestCase;

class ReactSecurityOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV,
            'APP_REACT_WORKSPACE' => 'true',
            'APP_SECURITY_OVERVIEW_PILOT' => 'false',
            'AUTH_TWO_FACTOR' => 'true',
            'AUTH_PASSKEYS' => 'true',
            'AUTH_EMAIL_VERIFICATION' => 'false',
        ];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_canonical_react_overview_and_json_rename_keep_owner_and_confirmation_guards(): void
    {
        $this->withoutVite();

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $owned = $owner->passkeys()->create([
            'name' => 'Owner laptop', 'credential_id' => 'b3duZXI', 'credential' => ['fixture-private' => true],
        ]);
        $foreign = $other->passkeys()->create([
            'name' => 'Other laptop', 'credential_id' => 'b3RoZXI', 'credential' => ['fixture-private' => true],
        ]);
        $api = '/api/v1/account/security';
        $edit = route('account.security.passkeys.update', $owned);

        $this->get('/account/security')->assertRedirect('/login');
        $this->actingAs($owner)->get($api)->assertStatus(423);
        $this->patchJson($edit, ['name' => 'Updated'])->assertStatus(423);
        $confirmation = '/api/v1/account/security/confirmation?factor=passkey&passkey_id=';
        $this->getJson($confirmation.$owned->getKey())->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => time()]);
        $this->get('/account/security')->assertOk()->assertViewIs('pages.workspace-react')
            ->assertSee('data-security-overview', false)->assertDontSee('Owner laptop');
        $this->get($api)->assertOk()->assertJsonCount(1, 'data.passkeys')
            ->assertJsonPath('data.passkeys.0.name', 'Owner laptop')
            ->assertJsonMissingPath('data.passkeys.0.credential')
            ->assertJsonMissingPath('data.passkeys.0.credential_id')
            ->assertDontSee('Other laptop');
        $this->patchJson(route('account.security.passkeys.update', $foreign), ['name' => 'Updated'])->assertNotFound();
        $this->patchJson($edit, ['name' => str_repeat('x', 101)])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->patchJson($edit, ['name' => 'Updated'])->assertNoContent();
        $this->assertSame('Updated', $owned->fresh()->name);
        $this->assertSame(['fixture-private' => true], $owned->fresh()->credential);

        $this->get(route('account.security.passkeys.remove.confirm', $owned))->assertOk()
            ->assertViewIs('pages.workspace-react')->assertSee('data-security-factor-confirmation', false)
            ->assertDontSee('Updated');
        $this->getJson($confirmation.$foreign->getKey())->assertNotFound();
        $this->getJson($confirmation.'missing')->assertNotFound();
        $this->getJson($confirmation.$owned->getKey())->assertOk()->assertExactJson(['data' => [
            'factor' => 'passkey',
            'action' => route('passkey.destroy', $owned, false),
            'name' => 'Updated',
        ]]);
        $this->getJson('/api/v1/account/security/confirmation?factor=authenticator')->assertNotFound();
        $owner->forceFill(['two_factor_secret' => encrypt('fixture-enrollment-secret'), 'two_factor_confirmed_at' => now()])->save();
        $this->get(route('account.security.totp.disable.confirm'))->assertOk()
            ->assertViewIs('pages.workspace-react')->assertSee('data-security-factor-confirmation', false);
        $this->getJson('/api/v1/account/security/confirmation?factor=authenticator')->assertOk()->assertExactJson(['data' => [
            'factor' => 'authenticator',
            'action' => route('two-factor.disable', absolute: false),
            'name' => null,
        ]])->assertDontSee('fixture-enrollment-secret');
    }

    public function test_react_recovery_requires_confirmed_identity_and_explicit_reveal_or_rotation(): void
    {
        $this->withoutVite();

        $old = ['fixture-recovery-before-rotation'];
        $encrypt = Fortify::currentEncrypter();
        $owner = User::factory()->create([
            'two_factor_secret' => $encrypt->encrypt('fixture-authenticator-secret'),
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $encrypt->encrypt(json_encode($old, JSON_THROW_ON_ERROR)),
        ]);
        $url = '/account/security/recovery-codes';
        $endpoint = '/api/v1/account/security/recovery';

        $this->postJson($endpoint.'/reveal')->assertUnauthorized();
        $this->actingAs($owner)->postJson($endpoint.'/reveal')->assertStatus(423);
        $this->postJson($endpoint.'/replace', ['confirmed' => true])->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => time()]);
        $this->get($url)->assertOk()->assertViewIs('pages.workspace-react')
            ->assertSee('data-security-recovery', false)->assertDontSee($old[0]);
        $this->get($url.'/replace')->assertOk()->assertDontSee($old[0]);
        $this->getJson($endpoint.'/reveal')->assertMethodNotAllowed();
        $this->postJson($endpoint.'/replace')->assertUnprocessable();
        $this->assertSame($old, $owner->fresh()->recoveryCodes());

        $revealed = $this->postJson($endpoint.'/reveal')->assertOk()->assertExactJson(['data' => ['codes' => $old]]);
        $this->assertTrue($revealed->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($revealed->headers->hasCacheControlDirective('private'));
        $this->postJson($endpoint.'/replace', ['confirmed' => true])->assertNoContent();
        $new = $owner->fresh()->recoveryCodes();
        $this->assertCount(8, $new);
        $this->assertSame([], array_values(array_intersect($old, $new)));
        $this->get($url)->assertOk()->assertDontSee($new[0])->assertDontSee($old[0]);
        $this->postJson($endpoint.'/reveal')->assertOk()->assertExactJson(['data' => ['codes' => $new]]);
    }
}
