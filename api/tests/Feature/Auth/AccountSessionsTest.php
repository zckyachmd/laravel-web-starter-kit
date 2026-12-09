<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountSessionsTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'SESSION_DRIVER' => 'database'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_list_exposes_only_active_owned_device_labels_not_raw_session_metadata(): void
    {
        config(['app.locale' => 'en']);
        $owner = User::factory()->create();
        $current = $this->useDatabaseSession($owner);
        $ownOther = $this->device($owner, 'Mozilla Android Chrome/140.0');
        $foreign = $this->device(User::factory()->create(), 'Mozilla iPad Version/1 Safari/1');
        $expired = $this->device($owner, 'Mozilla Linux Firefox/140.0', expired: true);

        $this->getJson('/api/v1/account/security/sessions')->assertNotFound();
        $this->get(route('account.security.sessions'))->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('This device')->assertSee('Chrome on Android')
            ->assertDontSee('Safari on iPad')->assertDontSee('Firefox on Linux')
            ->assertDontSee($current)->assertDontSee($ownOther)->assertDontSee($foreign)->assertDontSee($expired)
            ->assertDontSee('192.0.2.1')->assertDontSee('Mozilla Android Chrome/140.0');
    }

    public function test_single_revocation_needs_confirmation_and_cannot_target_current_or_foreign_sessions(): void
    {
        $owner = User::factory()->create();
        $current = $this->useDatabaseSession($owner);
        $target = $this->device($owner);
        $keep = $this->device($owner);
        $foreign = $this->device(User::factory()->create());
        $confirm = route('account.security.sessions.confirm');
        $destroy = route('account.security.sessions.destroy');

        $this->get($confirm.'?session='.urlencode($this->reference($target)))->assertOk()
            ->assertSee('data-overlay-prevent-backdrop-dismiss', false);
        $confirmation = $confirm.'?session='.urlencode($this->reference($target));
        $this->from($confirmation)->delete($destroy, ['session_reference' => $this->reference($target)])
            ->assertRedirect($confirmation)->assertSessionHasErrors('confirmed');
        $this->get($confirmation)->assertOk()->assertSeeInOrder([
            'id="confirm-device-session-description"', 'data-account-confirmation-error', 'name="session_reference"',
        ], false)->assertSee(__('account-security.confirmation_failed'));
        $this->deleteJson($destroy, ['session_reference' => $this->reference($target)])
            ->assertUnprocessable()->assertJsonValidationErrors('confirmed');

        foreach ([$current, $foreign] as $protected) {
            $this->deleteJson($destroy, ['session_reference' => $this->reference($protected), 'confirmed' => '1'])
                ->assertNotFound();
        }
        $this->deleteJson($destroy, ['confirmed' => '1'])->assertNotFound();
        $this->assertDatabaseHas('sessions', ['id' => $target]);

        $this->delete($destroy, ['session_reference' => $this->reference($target), 'confirmed' => '1'])
            ->assertStatus(303)->assertRedirectToRoute('account.security.sessions');
        $this->assertDatabaseMissing('sessions', ['id' => $target]);
        foreach ([$current, $keep, $foreign] as $id) {
            $this->assertDatabaseHas('sessions', ['id' => $id]);
        }
        $this->assertNotSame($owner->getRememberToken(), $owner->fresh()->getRememberToken());
        $this->assertAuthenticatedAs($owner);
    }

    public function test_bulk_revocation_keeps_current_foreign_and_expired_sessions(): void
    {
        $owner = User::factory()->create();
        $current = $this->useDatabaseSession($owner);
        $first = $this->device($owner);
        $second = $this->device($owner);
        $foreign = $this->device(User::factory()->create());
        $expired = $this->device($owner, expired: true);

        $this->delete(route('account.security.sessions.destroy'), ['scope' => 'others', 'confirmed' => '1'])
            ->assertStatus(303)->assertRedirectToRoute('account.security.sessions');

        foreach ([$first, $second] as $id) {
            $this->assertDatabaseMissing('sessions', ['id' => $id]);
        }
        foreach ([$current, $foreign, $expired] as $id) {
            $this->assertDatabaseHas('sessions', ['id' => $id]);
        }
    }

    public function test_revoking_sessions_requires_recent_password_confirmation(): void
    {
        $owner = User::factory()->create();
        $this->useDatabaseSession($owner, confirmed: false);
        $target = $this->device($owner);

        $this->delete(route('account.security.sessions.destroy'), [
            'session_reference' => $this->reference($target),
            'confirmed' => '1',
        ])->assertRedirectToRoute('password.confirm');
        $this->assertDatabaseHas('sessions', ['id' => $target]);
    }

    public function test_react_sessions_use_the_same_scope_and_recent_confirmation_checks(): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_REACT_WORKSPACE' => 'true', 'APP_REACT_SECURITY' => 'true'];

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }

        $endpoint = '/api/v1/account/security/sessions';
        $this->getJson($endpoint)->assertUnauthorized();

        config(['app.locale' => 'en']);
        $owner = User::factory()->create();
        $current = $this->useDatabaseSession($owner, confirmed: false);
        $target = $this->device($owner, 'Mozilla Android Chrome/140.0');
        $foreign = $this->device(User::factory()->create(), 'Mozilla iPad Version/1 Safari/1');
        $expired = $this->device($owner, expired: true);

        $this->get('/account/security/sessions')->assertOk()->assertViewIs('pages.workspace-react');
        $list = $this->getJson($endpoint)->assertOk()
            ->assertJsonCount(1, 'data.sessions')
            ->assertJsonPath('data.sessions.0.device', 'Chrome on Android')
            ->assertJsonPath('data.has_others', true)
            ->assertDontSee($target)->assertDontSee($current)->assertDontSee($foreign)->assertDontSee('192.0.2.1');
        $this->assertTrue($list->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($list->headers->hasCacheControlDirective('private'));
        $reference = $list->json('data.sessions.0.reference');
        $query = '?session='.urlencode($reference);
        $body = ['session_reference' => $reference, 'confirmed' => true];

        $this->get('/account/security/sessions/confirm'.$query)->assertRedirectToRoute('password.confirm');
        $this->getJson($endpoint.'/confirm'.$query)->assertStatus(423);
        $this->deleteJson($endpoint, $body)->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => time()]);
        $this->get('/account/security/sessions/confirm'.$query)->assertOk()->assertViewIs('pages.workspace-react');
        $this->getJson($endpoint.'/confirm'.$query)->assertOk();
        $this->getJson($endpoint.'/confirm?session='.urlencode($this->reference($foreign)))->assertNotFound();
        $this->deleteJson($endpoint, ['session_reference' => $reference])->assertUnprocessable();
        $this->deleteJson($endpoint, ['session_reference' => $this->reference($current), 'confirmed' => true])->assertNotFound();
        $this->deleteJson($endpoint, $body)->assertExactJson(['data' => ['removed' => 1]]);
        $this->assertDatabaseMissing('sessions', ['id' => $target]);
        foreach ([$current, $foreign, $expired] as $id) {
            $this->assertDatabaseHas('sessions', ['id' => $id]);
        }
        $this->assertAuthenticatedAs($owner);
    }

    private function useDatabaseSession(User $owner, bool $confirmed = true): string
    {
        // Session GC is independent of account revocation and must not delete the expired fixture.
        config(['session.driver' => 'database', 'session.lottery' => [0, 100]]);
        $this->actingAs($owner)->withSession($confirmed ? ['auth.password_confirmed_at' => time()] : []);
        $session = app('session.store');
        $session->save();
        $this->withCookie($session->getName(), $session->getId())->withCredentials();

        return $session->getId();
    }

    private function device(User $owner, string $agent = 'Chrome/140.0', bool $expired = false): string
    {
        $id = Str::random(40);
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $owner->getKey(),
            'ip_address' => '192.0.2.1',
            'user_agent' => $agent,
            'payload' => '',
            'last_activity' => $expired ? now()->subDay()->getTimestamp() : now()->getTimestamp(),
        ]);

        return $id;
    }

    private function reference(string $id): string
    {
        return Crypt::encryptString('account-session:'.$id);
    }
}
