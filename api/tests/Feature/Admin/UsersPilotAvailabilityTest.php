<?php

namespace Tests\Feature\Admin;

use App\Actions\Access\SyncAccessCatalog;
use App\Models\User;
use Illuminate\Auth\Access\Gate as AccessGate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UsersPilotAvailabilityTest extends TestCase
{
    #[DataProvider('deployments')]
    public function test_pilot_registration_and_guest_access_follow_the_deployment(string $mode, ?string $flag, bool $available): void
    {
        $this->bootDeployment($mode, $flag);

        $this->assertSame($available, Route::has('api.v1.users.index'));
        $this->assertSame($available, Route::has('api.v1.users.show'));
        $this->assertSame($available, Route::has('admin.pilot.users.index'));
        $this->assertSame($available, Route::has('admin.pilot.users.show'));
        $this->assertSame($mode !== 'public', Route::has('admin.users.index'));
        $this->assertSame($mode !== 'public', Route::has('login'));

        $response = $this->get('/api/v1/users?sort[]=invalid', ['Accept' => 'text/html']);
        $response->assertStatus($available ? 401 : 404)
            ->assertExactJson(['code' => $available ? 'unauthenticated' : 'not_found']);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $page = $this->get('/admin/pilot/users');
        if ($available) {
            $page->assertRedirectToRoute('login');
        } else {
            $page->assertNotFound();
        }
    }

    public function test_authorized_pilot_page_uses_the_external_view_and_allows_unverified_accounts_when_verification_is_off(): void
    {
        $this->bootDeployment('internal', 'true');
        Gate::swap(new AccessGate($this->app, fn () => Auth::user()));
        Gate::define(SyncAccessCatalog::ADMIN_ACCESS, fn (User $user): bool => true);
        Gate::define(SyncAccessCatalog::USER_DIRECTORY, fn (User $user): bool => true);
        $route = Route::getRoutes()->getByName('admin.pilot.users.index');

        $this->assertNotNull($route);
        $this->assertSame('pages.admin.users.pilot', $route->defaults['view']);

        $this->actingAs(User::factory()->unverified()->make())
            ->get('/admin/pilot/users')->assertOk()->assertViewIs('pages.admin.users.pilot')->assertSee('id="users-pilot"', false);
        $this->get('/api/v1/users?page=0', ['Accept' => 'text/html'])
            ->assertUnprocessable()->assertJsonPath('code', 'invalid_query');
    }

    /** @return array<string, array{string, ?string, bool}> */
    public static function deployments(): array
    {
        return [
            'public toggle on' => ['public', 'true', false],
            'internal toggle off' => ['internal', 'false', false],
            'hybrid default off' => ['hybrid', null, false],
            'internal toggle on' => ['internal', 'true', true],
            'hybrid toggle on' => ['hybrid', 'true', true],
        ];
    }

    private function bootDeployment(string $mode, ?string $flag): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => $mode, 'AUTH_EMAIL_VERIFICATION' => 'false'];
        unset($_ENV['APP_USERS_PILOT']);

        if ($flag !== null) {
            $_ENV['APP_USERS_PILOT'] = $flag;
        }

        try {
            $this->refreshApplication();
        } finally {
            $_ENV = $previous;
        }
    }
}
