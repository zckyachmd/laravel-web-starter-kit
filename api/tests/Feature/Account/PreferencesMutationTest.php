<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PreferencesMutationTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/api/v1/account/preferences';

    protected function setUp(): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => 'hybrid', 'APP_PREFERENCES_PILOT' => 'true', 'AUTH_EMAIL_VERIFICATION' => 'true'];
        try {
            parent::setUp();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_replace_and_reset_only_the_current_account(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $other->preferences()->create(['appearance' => 'light', 'locale' => 'en', 'timezone' => 'UTC']);
        $this->actingAs($owner);
        $reset = ['appearance' => null, 'locale' => null, 'timezone' => null];

        $this->putJson(self::URL, $reset)->assertNoContent();
        $this->assertNull($owner->preferences()->first());
        $input = ['appearance' => 'system', 'locale' => 'id', 'timezone' => 'Asia/Jakarta'];
        $response = $this->putJson(self::URL.'?user_id='.$other->id, $input)->assertNoContent();
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertDatabaseHas('user_preferences', ['user_id' => $owner->id] + $input);
        $this->assertDatabaseHas('user_preferences', ['user_id' => $other->id, 'appearance' => 'light', 'locale' => 'en', 'timezone' => 'UTC']);
        $this->putJson(self::URL, $reset)->assertNoContent();
        $this->assertDatabaseHas('user_preferences', ['user_id' => $owner->id] + $reset);
    }

    public function test_invalid_and_incomplete_json_never_writes(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $this->putJson(self::URL, ['appearance' => 'bad', 'locale' => 'fr', 'timezone' => '+0700'])
            ->assertUnprocessable()->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['appearance', 'locale', 'timezone']);
        $this->putJson(self::URL.'?locale=en', ['appearance' => null, 'timezone' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('locale');
        $this->putJson(self::URL, ['appearance' => null, 'locale' => null, 'timezone' => null, 'user_id' => $owner->id])
            ->assertUnprocessable()->assertJsonValidationErrors('preferences');
        $this->put(self::URL, ['appearance' => null, 'locale' => null, 'timezone' => null])->assertStatus(415);
        $this->assertNull($owner->preferences()->first());
    }

    public function test_json_validation_uses_the_same_localized_choice_messages_as_blade(): void
    {
        $owner = User::factory()->create();
        $owner->preferences()->create(['locale' => 'id']);
        $input = ['appearance' => 'bad', 'locale' => 'fr', 'timezone' => '+0700'];
        $messages = [
            'appearance' => __('account.preferences.invalid_appearance', [], 'id'),
            'locale' => __('account.preferences.invalid_locale', [], 'id'),
            'timezone' => __('account.preferences.invalid_timezone', [], 'id'),
        ];
        $this->actingAs($owner);
        $this->putJson(self::URL, $input)
            ->assertUnprocessable()->assertHeader('Content-Language', 'id')
            ->assertExactJson(['code' => 'validation_failed', 'errors' => array_map(fn (string $message): array => [$message], $messages)]);
        $this->from('/account/preferences')->put('/account/preferences', $input)
            ->assertRedirect('/account/preferences')->assertSessionHasErrors($messages);
        $this->assertDatabaseHas('user_preferences', ['user_id' => $owner->id, 'locale' => 'id', 'appearance' => null, 'timezone' => null]);
    }

    public function test_stale_session_and_csrf_proof_are_enforced(): void
    {
        $owner = User::factory()->create(['auth_version' => 2]);
        $input = ['appearance' => 'dark', 'locale' => 'en', 'timezone' => 'UTC'];
        $this->withSession([Auth::guard('web')->getName() => $owner->id, 'auth.version' => 1])
            ->putJson(self::URL, $input)->assertUnauthorized();

        $this->actingAs($owner)->withSession(['_token' => 'preferences-csrf-token', 'auth.version' => 2]);
        $this->app->instance('env', 'local');
        try {
            $this->putJson(self::URL, $input)->assertStatus(419);
            $this->putJson(self::URL, $input, ['X-CSRF-TOKEN' => 'wrong'])->assertStatus(419);
            $this->assertNull($owner->preferences()->first());
            $cookie = $this->getJson(self::URL)->assertOk()->getCookie('XSRF-TOKEN', false);
            $this->assertNotNull($cookie);
            $this->putJson(self::URL, $input, ['X-XSRF-TOKEN' => $cookie->getValue()])->assertNoContent();
        } finally {
            $this->app->instance('env', 'testing');
        }
    }

    public function test_write_limit_applies_to_preference_updates(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->putJson(self::URL, [])->assertUnprocessable();
        }

        $this->putJson(self::URL, [])->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertNull($owner->preferences()->first());
    }
}
