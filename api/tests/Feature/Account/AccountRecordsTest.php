<?php

namespace Tests\Feature\Account;

use App\Actions\Auth\AccountAccess;
use App\Models\User;
use App\Models\UserPreference;
use App\Models\UserProfile;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_identity_does_not_require_profile_or_preference_rows(): void
    {
        $user = User::factory()->create();

        $this->assertNull($user->profile()->first());
        $this->assertNull($user->preferences()->first());
    }

    public function test_empty_records_store_no_avatar_or_account_overrides(): void
    {
        $user = User::factory()->create();
        $user->profile()->create();
        $user->preferences()->create();

        $profile = $user->profile()->firstOrFail();
        $preferences = $user->preferences()->firstOrFail();

        $this->assertNull($profile->avatar_path);
        $this->assertNull($preferences->locale);
        $this->assertNull($preferences->timezone);
        $this->assertNull($preferences->appearance);
    }

    public function test_profile_and_preferences_round_trip_for_their_own_identity(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $profile = UserProfile::factory()->for($user)->create(['avatar_path' => 'avatars/example.webp']);
        $preferences = UserPreference::factory()->for($user)->create([
            'locale' => 'id',
            'timezone' => 'Asia/Jakarta',
            'appearance' => 'system',
        ]);
        UserProfile::factory()->for($other)->create();
        UserPreference::factory()->for($other)->create(['locale' => 'en']);

        $storedProfile = $user->profile()->firstOrFail();
        $this->assertTrue($storedProfile->is($profile));
        $this->assertSame('avatars/example.webp', $storedProfile->avatar_path);
        $stored = $user->preferences()->firstOrFail();
        $this->assertTrue($stored->is($preferences));
        $this->assertSame('id', $stored->locale);
        $this->assertSame('Asia/Jakarta', $stored->timezone);
        $this->assertSame('system', $stored->appearance);
        $this->assertTrue($profile->user()->firstOrFail()->is($user));
        $this->assertTrue($stored->user()->firstOrFail()->is($user));
    }

    public function test_a_second_profile_for_the_same_identity_is_rejected(): void
    {
        $user = User::factory()->create();
        $user->profile()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        $user->profile()->create();
    }

    public function test_a_second_preference_record_for_the_same_identity_is_rejected(): void
    {
        $user = User::factory()->create();
        $user->preferences()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        $user->preferences()->create();
    }

    public function test_profile_and_preferences_cannot_belong_to_a_missing_identity(): void
    {
        $user = User::factory()->create();
        $missingId = $user->getKey();
        $user->delete();

        foreach ([new UserProfile, new UserPreference] as $record) {
            $record->user()->associate($missingId);

            try {
                $record->save();
                $this->fail('A record cannot be saved for a missing identity.');
            } catch (QueryException $exception) {
                $this->assertSame(1452, (int) ($exception->errorInfo[1] ?? 0));
            }
        }
    }

    public function test_disabling_an_account_preserves_rows_while_physical_deletion_removes_them(): void
    {
        $user = User::factory()->create();
        $profile = UserProfile::factory()->for($user)->create();
        $preferences = UserPreference::factory()->for($user)->create();

        app(AccountAccess::class)->setActive($user, false);

        $this->assertFalse($user->refresh()->is_active);
        $this->assertTrue($user->profile()->firstOrFail()->is($profile));
        $this->assertTrue($user->preferences()->firstOrFail()->is($preferences));

        $user->delete();

        $this->assertModelMissing($profile);
        $this->assertModelMissing($preferences);
    }
}
