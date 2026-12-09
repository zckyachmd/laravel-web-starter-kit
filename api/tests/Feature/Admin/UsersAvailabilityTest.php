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

class UsersAvailabilityTest extends TestCase
{
    #[DataProvider('deployments')]
    public function test_directory_and_api_follow_the_deployment(string $mode): void
    {
        $this->bootDeployment($mode);
        $available = $mode !== 'public';

        $this->assertSame($available, Route::has('api.v1.users.index'));
        $this->assertSame($available, Route::has('api.v1.users.show'));
        $this->assertSame($mode !== 'public', Route::has('admin.users.index'));
        $this->assertSame($mode !== 'public', Route::has('login'));

        $response = $this->get('/api/v1/users?sort[]=invalid', ['Accept' => 'text/html']);
        $response->assertStatus($available ? 401 : 404)
            ->assertExactJson(['code' => $available ? 'unauthenticated' : 'not_found']);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $this->get('/admin/pilot/users')->assertNotFound();
        $page = $this->get('/admin/users');
        if ($available) {
            $page->assertRedirectToRoute('login');
        } else {
            $page->assertNotFound();
        }
    }

    public function test_authorized_canonical_page_uses_react_and_allows_unverified_accounts_when_verification_is_off(): void
    {
        $this->bootDeployment('internal');
        $this->withoutVite();
        Gate::swap(new AccessGate($this->app, fn () => Auth::user()));
        Gate::define(SyncAccessCatalog::ADMIN_ACCESS, fn (User $user): bool => true);
        Gate::define(SyncAccessCatalog::USER_DIRECTORY, fn (User $user): bool => true);

        $this->actingAs(User::factory()->unverified()->make())
            ->get('/admin/users')->assertOk()->assertViewIs('pages.workspace-react');
        $this->get('/api/v1/users?page=0', ['Accept' => 'text/html'])
            ->assertUnprocessable()->assertJsonPath('code', 'invalid_query');
    }

    /** @return list<array{string}> */
    public static function deployments(): array
    {
        return [['public'], ['internal'], ['hybrid']];
    }

    private function bootDeployment(string $mode): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => $mode, 'AUTH_EMAIL_VERIFICATION' => 'false'];
        $_ENV['APP_REACT_WORKSPACE'] = 'true';

        try {
            $this->refreshApplication();
        } finally {
            $_ENV = $previous;
        }
    }
}
