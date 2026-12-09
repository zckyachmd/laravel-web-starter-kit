<?php

namespace Tests\Feature\PublicSurface;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicLandingPilotTest extends TestCase
{
    #[DataProvider('deployments')]
    public function test_canonical_landing_preserves_server_html_and_preview_is_opt_in(string $mode, string $flag, string $react, bool $available): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => $mode, 'APP_LANDING_PILOT' => $flag, 'APP_REACT_WORKSPACE' => $react];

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
            $landing = $this->get('/')->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex')
                ->assertSee('<h1 id="landing-title">Selamat datang di Portable Example</h1>', false)
                ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
            if ($mode === 'hybrid') {
                $landing->assertSee('href="'.route('login').'"', false);
            } else {
                $landing->assertDontSee('href="'.url('/login').'"', false);
            }
            if ($react === 'true') {
                $landing->assertSee('data-react-landing-intro', false);
            } else {
                $landing->assertDontSee('data-react-landing-intro', false);
            }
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
            ->assertSee('data-react-landing-intro', false)
            ->assertSee('<h1 id="landing-title">Selamat datang di Portable Example</h1>', false);

        if ($mode === 'hybrid') {
            $response->assertSee('href="'.route('login').'"', false);
        } else {
            $response->assertDontSee('href="'.url('/login').'"', false);
        }
    }

    /** @return array<string, array{string, string, string, bool}> */
    public static function deployments(): array
    {
        return [
            'hybrid preview off with React canonical' => ['hybrid', 'false', 'true', false],
            'hybrid preview on with Blade canonical' => ['hybrid', 'true', 'false', true],
            'public preview on with Blade canonical' => ['public', 'true', 'false', true],
            'public preview on with React canonical' => ['public', 'true', 'true', true],
            'public preview off with Blade canonical' => ['public', 'false', 'false', false],
            'internal never serves preview' => ['internal', 'true', 'true', false],
        ];
    }
}
