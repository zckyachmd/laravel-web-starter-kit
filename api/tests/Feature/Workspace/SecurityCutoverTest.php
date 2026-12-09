<?php

namespace Tests\Feature\Workspace;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityCutoverTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        '/account/security' => ['data-security-overview', 'pages.account.security.index', 'data-account-totp'],
        '/account/security/sessions' => ['data-security-sessions', 'pages.account.security.sessions', 'data-account-device-sessions'],
        '/account/password' => ['data-security-password', 'pages.account.security.password', 'name="current_password"'],
    ];

    private const SESSION_CONFIRM = '/account/security/sessions/confirm?scope=others';

    #[DataProvider('protectedRenderers')]
    public function test_security_cutover_preserves_guards_and_the_native_fallback(string $mode, bool $react): void
    {
        $this->bootDeployment($mode, $react);

        foreach (array_keys(self::PAGES) as $path) {
            $this->get($path)->assertRedirectToRoute('login');
        }

        $this->actingAs(User::factory()->unverified()->create());
        foreach (array_keys(self::PAGES) as $path) {
            $this->get($path)->assertRedirectToRoute('verification.notice');
        }

        $this->actingAs(User::factory()->create());
        $this->get('/account/security')->assertRedirectToRoute('password.confirm');
        $this->get(self::SESSION_CONFIRM)->assertRedirectToRoute('password.confirm');
        $this->get('/account/security/sessions')->assertOk();
        $this->get('/account/password')->assertOk();
        $this->getJson('/api/v1/account/security')->assertStatus($react ? 423 : 404);
        $this->getJson('/api/v1/account/security/sessions/confirm?scope=others')->assertStatus($react ? 423 : 404);

        $this->withSession(['auth.password_confirmed_at' => time()]);
        foreach (self::PAGES as $path => [$marker, $blade, $native]) {
            $response = $this->get($path)->assertOk();
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
            if ($react) {
                $response->assertViewIs('pages.workspace-react')->assertSee($marker, false)->assertDontSee($native, false);
            } else {
                $response->assertViewIs($blade)->assertSee($native, false)->assertDontSee('id="workspace-app"', false);
            }
        }
        $this->get(self::SESSION_CONFIRM)->assertOk()
            ->assertViewIs($react ? 'pages.workspace-react' : 'pages.account.security.sessions');
        foreach (['/api/v1/account/security', '/api/v1/account/security/sessions'] as $path) {
            $this->getJson($path)->assertStatus($react ? 200 : 404);
        }
    }

    #[DataProvider('closedModes')]
    public function test_security_routes_are_absent_when_the_deployment_or_features_disable_them(string $mode, bool $features): void
    {
        $this->bootDeployment($mode, react: true, features: $features);
        foreach ([...array_keys(self::PAGES), self::SESSION_CONFIRM] as $path) {
            $this->get($path)->assertNotFound();
        }
        foreach (['/api/v1/account/security', '/api/v1/account/security/sessions', '/api/v1/account/security/sessions/confirm'] as $path) {
            $this->getJson($path)->assertNotFound();
        }
        $this->putJson('/user/password')->assertNotFound();
    }

    /** @return list<array{string, bool}> */
    public static function protectedRenderers(): array
    {
        return [['hybrid', true], ['hybrid', false], ['internal', true], ['internal', false]];
    }

    /** @return list<array{string, bool}> */
    public static function closedModes(): array
    {
        return [['public', true], ['internal', false]];
    }

    private function bootDeployment(string $mode, bool $react, bool $features = true): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV,
            'APP_MODE' => $mode,
            'APP_REACT_WORKSPACE' => $react ? 'true' : 'false',
            'APP_SECURITY_OVERVIEW_PILOT' => 'false',
            'APP_SESSIONS_PILOT' => 'false',
            'APP_ACCOUNT_PASSWORD_PILOT' => 'false',
            'AUTH_EMAIL_VERIFICATION' => 'true',
            'AUTH_TWO_FACTOR' => $features ? 'true' : 'false',
            'AUTH_PASSKEYS' => 'false',
            'AUTH_PASSWORD_UPDATE' => $features ? 'true' : 'false',
            'SESSION_DRIVER' => $features ? 'database' : 'array',
        ];

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }
    }
}
