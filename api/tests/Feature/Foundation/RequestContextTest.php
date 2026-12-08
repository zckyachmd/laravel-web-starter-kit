<?php

namespace Tests\Feature\Foundation;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class RequestContextTest extends TestCase
{
    public function test_error_responses_get_server_ids_and_context_does_not_leak(): void
    {
        $first = $this->get('/missing', ['X-Request-ID' => 'untrusted'])->assertNotFound();
        $id = $first->headers->get('X-Request-ID');
        $this->assertNotNull($id);
        $this->assertNotSame('untrusted', $id);
        $this->assertNull(Context::get('request_id'));
        $this->assertNotSame($id, $this->get('/missing')->headers->get('X-Request-ID'));
    }

    public function test_exception_details_are_excluded_from_response_and_report(): void
    {
        config(['app.debug' => false, 'observability.request_completion' => true]);
        Log::spy();
        Route::get('/broken', fn () => throw new RuntimeException('synthetic-sensitive-marker'));

        $response = $this->get('/broken?token=synthetic-sensitive-marker')->assertInternalServerError();
        $response->assertDontSee('synthetic-sensitive-marker');
        Log::shouldHaveReceived('error')->once()->with('http.request.failed', [
            'exception_type' => RuntimeException::class,
        ]);
        Log::shouldHaveReceived('info')->once();
    }

    public function test_health_check_has_a_request_id_but_skips_completion_logging(): void
    {
        config(['observability.request_completion' => true]);
        Log::spy();

        $this->get('/up?probe=1')->assertOk()->assertHeader('X-Request-ID');
        Log::shouldNotHaveReceived('info');
        $this->get('/missing')->assertNotFound();
        Log::shouldHaveReceived('info')->once();
    }
}
