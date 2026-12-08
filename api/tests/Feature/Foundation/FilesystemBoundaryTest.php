<?php

namespace Tests\Feature\Foundation;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FilesystemBoundaryTest extends TestCase
{
    public function test_only_the_public_media_root_is_linked(): void
    {
        $roots = config('filesystems.links');
        $this->assertSame([public_path('storage') => rtrim(Storage::disk('public_media')->path(''), DIRECTORY_SEPARATOR)], $roots);

        foreach (['private_media', 'temporary', 'backups'] as $disk) {
            $this->assertStringStartsWith(storage_path('app/private').DIRECTORY_SEPARATOR, Storage::disk($disk)->path(''));
            $this->assertFalse(Storage::disk($disk)->providesTemporaryUrls());
        }
    }
}
