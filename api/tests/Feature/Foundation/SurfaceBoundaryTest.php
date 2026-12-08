<?php

namespace Tests\Feature\Foundation;

use App\Models\User;
use Tests\TestCase;

class SurfaceBoundaryTest extends TestCase
{
    public function test_protected_routes_fail_closed(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->get('/admin')->assertRedirect('/login')->assertHeader('X-Robots-Tag', 'noindex');
        app()->setLocale('id');
        $this->getJson('/admin')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->get('/account', ['Accept' => 'text/html'])->assertRedirect('/login');
        $this->get('/account')->assertRedirect('/login')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs(new User)->get('/admin')->assertForbidden();
        $this->get('/')->assertOk();
    }
}
