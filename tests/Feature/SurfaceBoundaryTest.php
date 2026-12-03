<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class SurfaceBoundaryTest extends TestCase
{
    public function test_protected_routes_fail_closed(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->get('/admin')->assertUnauthorized()->assertHeader('X-Robots-Tag', 'noindex');
        $this->get('/account')->assertUnauthorized()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs(new User)->get('/admin')->assertForbidden();
        $this->get('/')->assertOk();
    }
}
