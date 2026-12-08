<?php

namespace Tests\Feature\PublicSurface;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicLandingPilotTest extends TestCase
{
    #[DataProvider('deployments')]
    public function test_landing_preview_is_opt_in_and_preserves_public_html(string $mode, string $flag, bool $available): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => $mode, 'APP_LANDING_PILOT' => $flag];

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }

        config(['app.name' => 'Portable Example']);
        app()->setLocale('id');

        $this->assertSame($available, Route::has('public.home.pilot'));

        if ($mode === 'internal') {
            $this->get('/')->assertRedirectToRoute('login');
        } else {
            $this->get('/')->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex')
                ->assertSee('Selamat datang di Portable Example')
                ->assertDontSee('landing-intro-pilot', false);
        }

        $response = $this->get('/landing/pilot');

        if (! $available) {
            $response->assertNotFound();

            return;
        }

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertHeader('Content-Language', 'id')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('aria-labelledby="landing-title"', false)
            ->assertSee('id="landing-intro-fallback"', false)
            ->assertSee('<h1 id="landing-title">Selamat datang di Portable Example</h1>', false)
            ->assertSee('id="landing-intro-pilot" hidden', false);

        if ($mode === 'hybrid') {
            $response->assertSee('href="'.route('login').'"', false);
        } else {
            $response->assertDontSee('href="'.url('/login').'"', false);
        }
    }

    /** @return array<string, array{string, string, bool}> */
    public static function deployments(): array
    {
        return [
            'hybrid off' => ['hybrid', 'false', false],
            'hybrid on' => ['hybrid', 'true', true],
            'public on' => ['public', 'true', true],
            'public off' => ['public', 'false', false],
            'internal on' => ['internal', 'true', false],
        ];
    }
}
