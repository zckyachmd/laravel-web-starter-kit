<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PreferencesPilotTest extends TestCase
{
    #[DataProvider('modes')]
    public function test_preferences_pilot_follows_account_mode_and_feature_flag(string $mode, string $flag, bool $available): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => $mode, 'APP_PREFERENCES_PILOT' => $flag, 'APP_PROFILE_PILOT' => 'false', 'AUTH_EMAIL_VERIFICATION' => 'false'];

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }

        $this->assertSame($available, Route::has('account.preferences.pilot'));
        $this->assertSame($available, Route::has('account.preferences.react'));
        $this->assertSame($available, Route::has('api.v1.account.profile-shell'));
        $this->assertFalse(Route::has('api.v1.account.profile'));
        if ($available) {
            $this->get('/account/preferences/react')->assertRedirectToRoute('login');
            $this->getJson('/api/v1/account/profile-shell')->assertUnauthorized();
        } else {
            $this->get('/account/preferences/react')->assertNotFound();
        }
        $guest = $this->get('/account/preferences/pilot');
        if (! $available) {
            $guest->assertNotFound();

            return;
        }

        $guest->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->make());
        $react = $this->get('/account/preferences/react')->assertOk()->assertSee('preferences-app');
        $this->assertTrue($react->headers->hasCacheControlDirective('no-store'));
        $shell = $this->getJson('/api/v1/account/profile-shell')->assertOk();
        $this->assertTrue($shell->headers->hasCacheControlDirective('no-store'));
        $response = $this->get('/account/preferences/pilot')->assertOk()
            ->assertSee('data-preferences-theme-pilot', false)
            ->assertSee('data-preferences-theme-fallback', false)
            ->assertSee(route('account.preferences.update'))
            ->assertSee(route('account.preferences.reset'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->get('/account/preferences')->assertOk()->assertDontSee('data-preferences-theme-pilot', false);
    }

    /** @return array<string, array{string, string, bool}> */
    public static function modes(): array
    {
        return [
            'hybrid off' => ['hybrid', 'false', false],
            'hybrid on' => ['hybrid', 'true', true],
            'internal on' => ['internal', 'true', true],
            'public on' => ['public', 'true', false],
        ];
    }
}
