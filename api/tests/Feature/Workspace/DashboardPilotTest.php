<?php

namespace Tests\Feature\Workspace;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardPilotTest extends TestCase
{
    #[DataProvider('deployments')]
    public function test_pilot_is_opt_in_and_never_registered_for_public_only_mode(string $mode, string $flag, bool $available): void
    {
        $this->bootDeployment($mode, $flag);

        $this->assertSame($available, Route::has('dashboard.pilot'));
        $this->assertSame($available, Route::has('dashboard.pilot.help'));
        $this->assertSame($mode !== 'public', Route::has('dashboard'));
        $response = $this->get('/dashboard/pilot');

        if ($available) {
            $response->assertRedirectToRoute('login');
            $this->get('/dashboard/pilot/help')->assertRedirectToRoute('login');

            $this->actingAs(User::factory()->make())
                ->get('/dashboard/pilot')
                ->assertOk()
                ->assertSee('id="dashboard-pilot"', false)
                ->assertSee('id="dashboard-pilot-fallback"', false)
                ->assertSee(__('workspace.no_data_heading'))
                ->assertDontSee('/__dev/');
            $this->get('/dashboard')->assertOk()->assertDontSee('id="dashboard-pilot"', false);
            $this->get('/dashboard/pilot/help')->assertOk()
                ->assertSee('id="workspace-help-pilot"', false)
                ->assertSee('id="workspace-help-fallback"', false)
                ->assertSee(__('workspace.help_heading'))
                ->assertDontSee('/__dev/');
            $this->get('/dashboard/help')->assertOk()->assertDontSee('id="workspace-help-pilot"', false);
        } else {
            $response->assertNotFound();
            $this->get('/dashboard/pilot/help')->assertNotFound();
        }
    }

    public function test_pilot_keeps_the_existing_email_verification_guard(): void
    {
        $this->bootDeployment('hybrid', 'true', 'true');

        $this->actingAs(User::factory()->unverified()->make())
            ->get('/dashboard/pilot')
            ->assertRedirectToRoute('verification.notice');
        $this->get('/dashboard/pilot/help')->assertRedirectToRoute('verification.notice');
    }

    /** @return array<string, array{string, string, bool}> */
    public static function deployments(): array
    {
        return [
            'hybrid off' => ['hybrid', 'false', false],
            'hybrid on' => ['hybrid', 'true', true],
            'internal on' => ['internal', 'true', true],
            'public forced on' => ['public', 'true', false],
        ];
    }

    private function bootDeployment(string $mode, string $flag, string $verification = 'false'): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => $mode, 'APP_DASHBOARD_PILOT' => $flag, 'AUTH_EMAIL_VERIFICATION' => $verification];

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }
    }
}
