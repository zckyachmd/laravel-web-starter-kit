<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_avatar_api_is_opt_in_and_supports_only_its_declared_methods(): void
    {
        $this->bootProfilePilot(false);
        $this->postJson('/api/v1/account/avatar')->assertNotFound()->assertExactJson(['code' => 'not_found']);

        $this->bootProfilePilot();
        $this->actingAs(User::factory()->create());
        $this->putJson('/api/v1/account/avatar')->assertStatus(405);
        $this->postJson('/api/v1/account/avatar', ['_method' => 'DELETE'])->assertStatus(405);
    }

    public function test_owner_can_upload_and_remove_a_private_avatar_through_json(): void
    {
        $this->bootProfilePilot();
        $disk = Storage::fake('private_media');
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->postJson('/api/v1/account/avatar', ['photo' => $this->photo()])->assertUnauthorized();
        $this->actingAs($owner)->postJson('/api/v1/account/avatar', ['photo' => UploadedFile::fake()->createWithContent('bad.png', 'not an image')])
            ->assertUnprocessable()->assertJsonPath('code', 'validation_failed')->assertJsonStructure(['errors' => ['photo']]);

        $response = $this->postJson('/api/v1/account/avatar', ['photo' => $this->photo()])
            ->assertOk()->assertJsonStructure(['data' => ['avatar_url']]);
        $url = $response->json('data.avatar_url');
        $this->assertIsString($url);
        $profile = $owner->profile()->firstOrFail();
        $path = $profile->avatar_path;
        $this->assertIsString($path);
        $disk->assertExists($path);
        $this->assertStringStartsWith('/account/profile/photo/', $url);
        $this->actingAs($other)->get($url)->assertNotFound();

        $this->actingAs($owner)->deleteJson('/api/v1/account/avatar')->assertOk()->assertExactJson(['data' => ['avatar_url' => null]]);
        $disk->assertMissing($path);
        $this->assertNull($profile->fresh()->avatar_path);
    }

    private function bootProfilePilot(bool $enabled = true): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => 'hybrid', 'APP_PROFILE_PILOT' => $enabled ? 'true' : 'false'];

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }
    }

    private function photo(): UploadedFile
    {
        $chunk = static fn (string $type, string $value): string => pack('N', strlen($value)).$type.$value.pack('N', crc32($type.$value));
        $image = gzcompress(str_repeat("\x00".str_repeat("\x32\x89\xb8", 80), 80));
        $png = "\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', 80, 80, 8, 2, 0, 0, 0)).$chunk('IDAT', $image).$chunk('IEND', '');

        return UploadedFile::fake()->createWithContent('avatar.png', $png);
    }
}
