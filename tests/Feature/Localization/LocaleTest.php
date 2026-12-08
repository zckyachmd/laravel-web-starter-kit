<?php

namespace Tests\Feature\Localization;

use Tests\TestCase;

class LocaleTest extends TestCase
{
    public function test_invalid_locale_uses_supported_fallback_and_restores_original_locale(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        app()->setLocale('unsupported');
        config(['app.fallback_locale' => 'id', 'session.driver' => 'array']);

        $this->get('/')->assertOk()->assertHeader('Content-Language', 'id')->assertSee('Selamat datang di');
        $this->assertSame('unsupported', app()->currentLocale());

        config(['app.fallback_locale' => 'unsupported']);
        $this->get('/')->assertOk()->assertHeader('Content-Language', 'en')->assertSee('Welcome to');
    }
}
