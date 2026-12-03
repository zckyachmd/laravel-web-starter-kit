<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SurfaceBoundaryTest extends TestCase
{
    public function test_protected_routes_fail_closed(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->get('/admin')->assertUnauthorized()->assertHeader('X-Robots-Tag', 'noindex');
        app()->setLocale('id');
        $this->getJson('/admin')->assertUnauthorized()->assertExactJson(['message' => __('app.unauthenticated')]);
        $this->get('/account', ['Accept' => 'text/html'])->assertUnauthorized()->assertSee(__('app.unauthenticated'));
        $this->get('/account')->assertUnauthorized()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs(new User)->get('/admin')->assertForbidden();
        $this->get('/')->assertOk();
    }

    public function test_named_login_route_restores_native_authentication_responses(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        Route::get('/login', fn () => 'Login')->name('login');
        Route::getRoutes()->refreshNameLookups();

        $this->get('/account', ['Accept' => 'text/html'])->assertRedirect(route('login'));
        $this->getJson('/account')->assertUnauthorized()->assertJsonStructure(['message']);
    }
}
