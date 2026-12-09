<?php

namespace Tests\Feature\Workspace;

use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WorkspaceManifestRecoveryTest extends TestCase
{
    #[DataProvider('unavailableManifests')]
    public function test_workspace_responds_with_native_recovery_when_vite_cannot_generate_tags(?string $manifest): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => 'hybrid', 'APP_REACT_WORKSPACE' => 'true'];
        try {
            $this->refreshApplication();
        } finally {
            $_ENV = $previous;
        }
        $public = sys_get_temp_dir().'/workspace-assets-'.Str::uuid7();
        File::ensureDirectoryExists($public.'/build');
        $this->app->usePublicPath($public);
        if ($manifest !== null) {
            File::put($public.'/build/manifest.json', $manifest);
        }

        try {
            $this->get('/dashboard')->assertRedirectToRoute('login');
            $this->actingAs(User::factory()->make());

            $this->get('/dashboard')->assertServiceUnavailable()
                ->assertHeader('X-Robots-Tag', 'noindex')
                ->assertHeader('Cache-Control', 'no-store, private')
                ->assertSee('id="workspace-boot"', false)
                ->assertSeeText(__('workspace.boot_reload'))
                ->assertSee('href="'.e(route('dashboard')).'"', false)
                ->assertSee('id="workspace-boot-unavailable-styles"', false)
                ->assertDontSee('fonts.googleapis.com')
                ->assertDontSee('<script', false)
                ->assertDontSee('manifest.json')
                ->assertDontSee($public);

            $this->get('/account/preferences')->assertServiceUnavailable()
                ->assertSee('href="/dashboard"', false)
                ->assertSeeText(__('workspace.javascript_required'));
        } finally {
            File::deleteDirectory($public);
        }
    }

    /** @return array<string, array{?string}> */
    public static function unavailableManifests(): array
    {
        return [
            'missing file' => [null],
            'malformed JSON' => ['{"unterminated":'],
            'missing required entries' => ['{}'],
        ];
    }
}
