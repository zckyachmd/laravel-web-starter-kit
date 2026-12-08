<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Models\UserPreference;
use App\Support\AccountPreferences;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PreferencesApiTest extends TestCase
{
    private const string URL = '/api/v1/account/preferences';

    #[DataProvider('deployments')]
    public function test_endpoint_follows_mode_and_opt_in(string $mode, string $flag, bool $available): void
    {
        $this->bootDeployment($mode, $flag);
        $response = $this->get(self::URL);
        $response->assertStatus($available ? 401 : 404)
            ->assertExactJson(['code' => $available ? 'unauthenticated' : 'not_found']);
        $this->putJson(self::URL, [])->assertStatus($available ? 401 : 404);
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_owner_preferences_preserve_inheritance_and_explicit_system(): void
    {
        $this->bootDeployment('hybrid', 'true');
        $user = User::factory()->make();
        $user->setRelation('preferences', null);
        $this->actingAs($user)->withSession(['ui.locale' => 'id']);

        $response = $this->get(self::URL.'?user=another-account')->assertOk();
        $this->assertSame([
            'appearance' => null,
            'locale' => null,
            'timezone' => null,
            'defaults' => [
                'appearance' => AccountPreferences::defaultAppearance(),
                'locale' => config('app.locale'),
                'timezone' => AccountPreferences::defaultTimezone(),
            ],
            'timezones' => AccountPreferences::timezones(),
        ], $response->json('data'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $user->setRelation('preferences', new UserPreference(['appearance' => 'system', 'locale' => 'id', 'timezone' => 'Asia/Jakarta']));
        $this->get(self::URL)->assertOk()->assertJsonPath('data.appearance', 'system')
            ->assertJsonPath('data.locale', 'id')->assertJsonPath('data.timezone', 'Asia/Jakarta');
        $this->patchJson(self::URL, [])->assertStatus(405);
    }

    public function test_unverified_and_inactive_accounts_cannot_read_preferences(): void
    {
        $this->bootDeployment('hybrid', 'true', 'true');
        $response = $this->actingAs(User::factory()->unverified()->make())->get(self::URL);
        $response->assertForbidden()->assertExactJson(['code' => 'forbidden']);
        $this->putJson(self::URL, [])->assertForbidden();
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $this->actingAs(User::factory()->make(['is_active' => false]))
            ->get(self::URL)->assertUnauthorized()->assertExactJson(['code' => 'unauthenticated']);
        $this->putJson(self::URL, [])->assertUnauthorized();
    }

    /** @return array<string, array{string, string, bool}> */
    public static function deployments(): array
    {
        return [
            'hybrid off' => ['hybrid', 'false', false],
            'hybrid on' => ['hybrid', 'true', true],
            'internal on' => ['internal', 'true', true],
            'public on' => ['public', 'true', false],
        ];
    }

    private function bootDeployment(string $mode, string $flag, string $verification = 'false'): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => $mode, 'APP_PREFERENCES_PILOT' => $flag, 'AUTH_EMAIL_VERIFICATION' => $verification];

        try {
            $this->refreshApplication();
        } finally {
            $_ENV = $previous;
        }
    }
}
