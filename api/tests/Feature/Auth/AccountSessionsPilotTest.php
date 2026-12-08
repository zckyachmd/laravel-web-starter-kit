<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccountSessionsPilotTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'SESSION_DRIVER' => 'database', 'APP_SESSIONS_PILOT' => 'true'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_pilot_is_private_and_keeps_the_server_rendered_list_and_confirmation_links(): void
    {
        $this->withoutVite();
        config(['app.locale' => 'en', 'session.lottery' => [0, 100]]);
        $this->get('/account/security/sessions/pilot')->assertRedirectToRoute('login');

        $owner = User::factory()->create();
        $other = Str::random(40);
        DB::table('sessions')->insert([
            'id' => $other,
            'user_id' => $owner->getKey(),
            'ip_address' => '192.0.2.1',
            'user_agent' => 'Mozilla Android Chrome/140.0',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);

        $this->actingAs($owner);
        $response = $this->get('/account/security/sessions/pilot')->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('id="device-sessions-list-fallback"', false)
            ->assertSee('id="device-sessions-list-pilot" hidden', false)
            ->assertSee('Chrome on Android')
            ->assertSee(route('account.security.sessions.confirm').'?session=')
            ->assertDontSee($other)
            ->assertDontSee('192.0.2.1')
            ->assertDontSee('Mozilla Android Chrome/140.0');
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $this->get('/account/security/sessions')->assertOk()
            ->assertSee('Chrome on Android')
            ->assertDontSee('device-sessions-list-pilot', false);
    }
}
