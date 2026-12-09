<?php

namespace Tests\Feature\Workspace;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardReactTest extends TestCase
{
    #[DataProvider('deployments')]
    public function test_canonical_routes_use_react_in_account_modes(string $mode): void
    {
        $this->bootDeployment($mode);

        $this->assertSame($mode !== 'public', Route::has('dashboard'));
        $this->get('/dashboard/pilot')->assertNotFound();
        $this->get('/dashboard/pilot/help')->assertNotFound();

        foreach (['/dashboard', '/dashboard/help'] as $path) {
            if ($mode === 'public') {
                $this->get($path)->assertNotFound();
            } else {
                $this->get($path)->assertRedirectToRoute('login');
            }
        }

        if ($mode !== 'public') {
            $this->actingAs(User::factory()->make());
            foreach (['/dashboard', '/dashboard/help'] as $path) {
                $this->get($path)->assertOk()->assertViewIs('pages.workspace-react')->assertDontSee('/__dev/');
            }
        }
    }

    public function test_canonical_routes_keep_the_existing_email_verification_guard(): void
    {
        $this->bootDeployment('hybrid', 'true');

        $this->actingAs(User::factory()->unverified()->make())
            ->get('/dashboard')
            ->assertRedirectToRoute('verification.notice');
        $this->get('/dashboard/help')->assertRedirectToRoute('verification.notice');
    }

    /** @return list<array{string}> */
    public static function deployments(): array
    {
        return [['public'], ['internal'], ['hybrid']];
    }

    private function bootDeployment(string $mode, string $verification = 'false'): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => $mode, 'AUTH_EMAIL_VERIFICATION' => $verification];

        $_ENV['APP_REACT_WORKSPACE'] = 'true';

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }
    }
}
