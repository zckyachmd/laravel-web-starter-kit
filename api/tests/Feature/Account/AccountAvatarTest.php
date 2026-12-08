<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_owner_can_save_replace_and_remove_a_private_raster_photo(): void
    {
        $disk = Storage::fake('private_media');
        $account = User::factory()->create(['name' => 'Jamie Reader']);
        $other = User::factory()->create(['name' => 'Other Account']);
        $profilePage = route('account.profile.show');
        $edit = route('account.avatar.edit');
        $update = route('account.avatar.update');

        $this->get($edit)->assertRedirectToRoute('login');
        $this->put($update)->assertRedirectToRoute('login');
        $this->delete(route('account.avatar.destroy'))->assertRedirectToRoute('login');

        $this->actingAs($account)->get($profilePage)->assertOk()
            ->assertSee($edit)->assertDontSee('id="account-avatar-form"', false)->assertDontSee('data-ui-avatar-image', false);
        $this->get($edit)->assertOk()->assertSee('multipart/form-data');
        $this->post($update, ['_method' => 'PUT', 'photo' => $this->photo(), 'user_id' => $other->id])
            ->assertRedirect($profilePage)->assertSessionHas('status', 'account-avatar-updated');

        $profile = $account->profile()->firstOrFail();
        $old = $profile->avatar_path;
        $firstUrl = $profile->avatarUrl();
        $this->assertIsString($old);
        $this->assertIsString($firstUrl);
        $this->assertMatchesRegularExpression('/^avatars\/[0-9a-f-]{36}\.png$/', $old);
        $disk->assertExists($old);
        Storage::fake('public_media')->assertMissing($old);
        $this->assertNull($other->profile()->first());
        $this->get($profilePage)->assertOk()->assertSee($firstUrl)->assertSee('data-ui-avatar-image', false);
        $response = $this->get($firstUrl)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame($this->png(), $response->streamedContent());

        $this->actingAs($other)->get($firstUrl)->assertNotFound();
        $this->delete(route('account.avatar.destroy'), ['user_id' => $account->id])->assertRedirect($profilePage);
        $disk->assertExists($old);

        $this->actingAs($account)->put($update, ['photo' => $this->photo('another.png')])->assertRedirect($profilePage);
        $changed = $profile->fresh();
        $new = $changed->avatar_path;
        $this->assertIsString($new);
        $this->assertNotSame($old, $new);
        $disk->assertMissing($old);
        $disk->assertExists($new);
        $this->get($firstUrl)->assertNotFound();

        $newUrl = $changed->avatarUrl();
        $this->assertIsString($newUrl);
        $this->get($edit.'?confirm_remove=1')->assertOk()->assertSee('data-account-avatar-remove-form', false);
        $this->delete(route('account.avatar.destroy'))->assertRedirect($profilePage)->assertSessionHas('status', 'account-avatar-removed');
        $disk->assertMissing($new);
        $this->assertNull($profile->fresh()->avatar_path);
        $this->get($newUrl)->assertNotFound();
        $this->get($profilePage)->assertOk()->assertDontSee('data-ui-avatar-image', false);
    }

    public function test_invalid_content_limits_and_missing_storage_fail_closed(): void
    {
        $disk = Storage::fake('private_media');
        $account = User::factory()->create();
        $edit = route('account.avatar.edit');
        $update = route('account.avatar.update');

        $this->actingAs($account);
        foreach ([
            UploadedFile::fake()->createWithContent('wrong.png', '<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80"/>'),
            UploadedFile::fake()->createWithContent('pixel-bound.png', $this->png(2049, 64)),
            UploadedFile::fake()->createWithContent('byte-bound.png', $this->png().str_repeat('x', 2 * 1024 * 1024)),
        ] as $upload) {
            $this->put($update, ['photo' => $upload])->assertRedirect($edit)->assertSessionHasErrorsIn('avatar', 'photo');
        }

        $this->assertNull($account->profile()->first());
        $this->assertSame([], $disk->allFiles());
        $path = 'avatars/9f213e03-cb5b-4dd2-a65b-9d277e16c7da.png';
        $row = $account->profile()->create(['avatar_path' => $path]);
        $url = $row->avatarUrl();
        $this->assertIsString($url);
        $this->get($url)->assertNotFound();
        $this->assertNull((new UserProfile(['avatar_path' => 'avatars/../report.pdf']))->avatarUrl());
    }

    public function test_staged_replacement_is_removed_when_the_reference_cannot_commit(): void
    {
        $disk = Storage::fake('private_media');
        $account = User::factory()->create();
        $old = 'avatars/9f213e03-cb5b-4dd2-a65b-9d277e16c7da.png';
        $disk->put($old, $this->png());
        $account->profile()->create(['avatar_path' => $old]);

        Event::listen('eloquent.saving: '.UserProfile::class, function () use ($disk, $old): bool {
            $disk->assertExists($old);
            $this->assertCount(2, $disk->allFiles());

            return false;
        });

        $this->actingAs($account)->put(route('account.avatar.update'), ['photo' => $this->photo()])
            ->assertRedirectToRoute('account.avatar.edit')->assertSessionHasErrorsIn('avatar', 'photo');
        $this->assertSame($old, $account->profile()->firstOrFail()->avatar_path);
        $this->assertSame([$old], $disk->allFiles());
    }

    private function photo(string $name = 'original.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $this->png());
    }

    private function png(int $width = 80, int $height = 80): string
    {
        $chunk = static function (string $type, string $value): string {
            return pack('N', strlen($value)).$type.$value.pack('N', crc32($type.$value));
        };

        $image = gzcompress(str_repeat("\x00".str_repeat("\x32\x89\xb8", $width), $height));
        $this->assertIsString($image);

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', $image).$chunk('IEND', '');
    }
}
