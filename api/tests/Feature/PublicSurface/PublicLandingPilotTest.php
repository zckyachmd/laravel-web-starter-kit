<?php

namespace Tests\Feature\PublicSurface;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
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
            $this->assertSame($mode === 'hybrid' ? 2 : 0,
                substr_count((string) $landing->getContent(), 'href="'.url('/login').'"'));
            $landing->assertDontSee('href="'.url('/sign-in').'"', false);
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

        $this->assertSame($mode === 'hybrid' ? 2 : 0,
            substr_count((string) $response->getContent(), 'href="'.url('/login').'"'));
        $response->assertDontSee('href="'.url('/sign-in').'"', false);
    }

    public function test_public_brand_mark_shares_the_configured_image_in_chrome_and_hero(): void
    {
        config(['app.brand_logo' => null]);
        $this->withoutVite();
        $default = $this->get('/')->assertOk();
        $this->assertMatchesRegularExpression('/class="public-brand__mark"[^>]*>\s*<svg/', (string) $default->getContent());
        $this->assertMatchesRegularExpression('/class="public-hero__emblem"[^>]*>\s*<svg/', (string) $default->getContent());

        config(['app.brand_logo' => 'preview-brand.svg']);
        $source = asset('preview-brand.svg');
        $this->get('/')->assertOk()
            ->assertSee('<img src="'.$source.'" width="36" height="36" alt="">', false)
            ->assertSee('<img src="'.$source.'" width="72" height="72" alt="">', false);
        $this->get('/login')->assertOk()
            ->assertSee('<img src="'.$source.'" width="36" height="36" alt="">', false)
            ->assertDontSee('<nav aria-label="'.__('public.navigation').'">', false);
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

    public function test_static_hero_requires_both_flags_and_a_compatible_private_artifact(): void
    {
        $this->withoutVite();
        $scratch = sys_get_temp_dir().'/landing-build-'.Str::uuid();
        File::ensureDirectoryExists($scratch.'/bootstrap/cache');
        File::ensureDirectoryExists($scratch.'/public/build');
        $this->app->useBootstrapPath($scratch.'/bootstrap')->usePublicPath($scratch.'/public');

        try {
            config(['app.landing_pilot' => true, 'app.react_workspace' => true, 'app.name' => 'A & B </script>']);
            $this->get('/')->assertOk()->assertDontSee('data-landing-hero-build', false);

            $manifest = '{"fixture":true}';
            File::put(public_path('build/manifest.json'), $manifest);
            $mark = '<div class="public-hero__artwork" aria-hidden="true"><div class="public-hero__emblem">__LANDING_BRAND__</div></div>';
            $body = '<div class="public-hero__intro"><span>__LANDING_LABEL__</span><h1 id="landing-title">__LANDING_TITLE__</h1><p>__LANDING_DESCRIPTION__</p></div>';
            $bodyStart = '<section class="public-hero" aria-labelledby="landing-title"><div class="public-hero__body" data-landing-hero-build="">';
            $public = $bodyStart.$body.'</div>'.$mark.'</section>';
            $signIn = $bodyStart.$body.'<a href="__LANDING_HREF__">__LANDING_ACTION__</a></div>'.$mark.'</section>';
            $build = [
                'version' => 2, 'manifest' => hash('sha256', $manifest),
                'integrity' => hash('sha256', $public."\n".$signIn), 'public' => $public, 'signIn' => $signIn,
            ];
            $artifact = $this->app->bootstrapPath('cache/landing-hero.v2.json');
            File::put($artifact, json_encode($build, JSON_THROW_ON_ERROR));

            $built = $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex')
                ->assertSee('data-landing-hero-build', false)
                ->assertSee('A &amp; B &lt;/script&gt;', false)
                ->assertDontSee('__LANDING_');
            $this->assertMatchesRegularExpression('/class="public-hero__emblem"[^>]*>\s*<svg/', (string) $built->getContent());

            config(['app.brand_logo' => 'configured-landing-mark.svg']);
            $asset = asset('configured-landing-mark.svg');
            $this->get('/')->assertOk()
                ->assertSee('<img src="'.$asset.'" width="36" height="36" alt="">', false)
                ->assertSee('<img src="'.$asset.'" width="72" height="72" alt="">', false);
            config(['app.brand_logo' => null]);

            foreach (['app.landing_pilot', 'app.react_workspace'] as $flag) {
                config([$flag => false]);
                $this->get('/')->assertOk()->assertDontSee('data-landing-hero-build', false);
                config([$flag => true]);
            }

            $hot = public_path('hot');
            File::put($hot, 'http://localhost:8649');
            $this->get('/')->assertOk()->assertDontSee('data-landing-hero-build', false);
            File::delete($hot);

            $missingSlot = str_replace('__LANDING_ACTION__', 'missing', $signIn);
            foreach ([
                '[broken',
                json_encode([...$build, 'version' => 1], JSON_THROW_ON_ERROR),
                json_encode([...$build, 'manifest' => str_repeat('0', 64)], JSON_THROW_ON_ERROR),
                json_encode([...$build, 'signIn' => $missingSlot], JSON_THROW_ON_ERROR),
                json_encode([...$build, 'signIn' => $missingSlot, 'integrity' => hash('sha256', $public."\n".$missingSlot)], JSON_THROW_ON_ERROR),
            ] as $contents) {
                File::put($artifact, $contents);
                $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex')
                    ->assertSee('id="landing-title"', false)
                    ->assertDontSee('data-landing-hero-build', false);
            }
        } finally {
            File::deleteDirectory($scratch);
        }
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
