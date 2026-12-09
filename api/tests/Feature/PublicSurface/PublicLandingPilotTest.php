<?php

namespace Tests\Feature\PublicSurface;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicLandingPilotTest extends TestCase
{
    #[DataProvider('deployments')]
    public function test_canonical_landing_preserves_server_html_and_preview_is_opt_in(string $mode, string $flag, string $react, bool $available, string $locale): void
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
        app()->setLocale($locale);

        [$heading, $intro] = match ([$mode, $locale]) {
            ['public', 'id'] => ['Selamat datang di Portable Example', 'Halaman ini terbuka untuk semua orang.'],
            ['public', 'en'] => ['Welcome to Portable Example', 'This page is open to everyone.'],
            default => $locale === 'id'
                ? ['Selamat datang di Portable Example', 'Masuk untuk melanjutkan ke aplikasi.']
                : ['Welcome to Portable Example', 'Sign in to continue to the application.'],
        };

        $this->assertSame($available, Route::has('public.home.pilot'));

        if ($mode === 'internal') {
            $this->get('/')->assertRedirectToRoute('login');
        } else {
            $landing = $this->get('/')->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex')
                ->assertSee('<h1 id="landing-title">'.$heading.'</h1>', false)
                ->assertSee('<p>'.$intro.'</p>', false)
                ->assertSee('<meta name="description" content="'.$intro.'">', false)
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
            ->assertHeader('Content-Language', $locale)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('aria-labelledby="landing-title"', false)
            ->assertSee('data-react-landing-intro', false)
            ->assertSee('<h1 id="landing-title">'.$heading.'</h1>', false)
            ->assertSee('<p>'.$intro.'</p>', false)
            ->assertSee('<meta name="description" content="'.$intro.'">', false);

        if ($mode === 'hybrid') {
            $response->assertSee('href="'.route('login').'"', false);
        } else {
            $response->assertDontSee('href="'.url('/login').'"', false);
        }
    }

    public function test_handoff_encodes_brand_text_without_ending_the_json_script(): void
    {
        config(['app.react_workspace' => true, 'app.name' => 'A & B </script>']);
        $this->withoutVite();

        $response = $this->get('/')->assertOk()
            ->assertSee('A &amp; B &lt;/script&gt;', false);
        $matched = preg_match('~<script type="application/json" id="landing-hero-data">([^<]+)</script>~', (string) $response->getContent(), $matches);

        $this->assertSame(1, $matched);
        $page = json_decode($matches[1], associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(__('public.welcome', ['app' => 'A & B </script>']), $page['title']);
    }

    /** @return array<string, array{string, string, string, bool, string}> */
    public static function deployments(): array
    {
        return [
            'hybrid preview off with React canonical' => ['hybrid', 'false', 'true', false, 'en'],
            'hybrid preview on with Blade canonical' => ['hybrid', 'true', 'false', true, 'id'],
            'public preview on with Blade canonical' => ['public', 'true', 'false', true, 'id'],
            'public preview on with React canonical' => ['public', 'true', 'true', true, 'en'],
            'public preview off with Blade canonical' => ['public', 'false', 'false', false, 'id'],
            'internal never serves preview' => ['internal', 'true', 'true', false, 'en'],
        ];
    }
}
