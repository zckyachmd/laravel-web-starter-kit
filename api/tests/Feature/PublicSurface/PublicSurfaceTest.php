<?php

namespace Tests\Feature\PublicSurface;

use App\Mail\AccountNotice;
use Illuminate\Foundation\Vite;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class PublicSurfaceTest extends TestCase
{
    public function test_landing_uses_the_app_brand_and_resolves_the_sign_in_destination(): void
    {
        config(['app.name' => 'Portable Example']);
        app()->setLocale('id');

        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertHeader('Content-Language', 'id')
            ->assertSee('Selamat datang di Portable Example')
            ->assertSee(route('login'));

        $this->get(route('public.sign-in'))->assertRedirectToRoute('login');
        $this->get(route('login'))->assertOk()->assertSee('Masuk ke akun')->assertSee('<form', false);

        $login = Route::getRoutes()->getByName('login');
        $login->setAction([...$login->getAction(), 'as' => 'fixture.login']);
        Route::getRoutes()->refreshNameLookups();

        $this->get('/')->assertOk()->assertSee(route('public.sign-in'));
        $this->get(route('public.sign-in'))
            ->assertStatus(503)
            ->assertSee('Layanan masuk belum tersedia.')
            ->assertDontSee('<form', false);
    }

    public function test_standalone_error_page_uses_only_allowlisted_browser_appearance(): void
    {
        config(['app.debug' => false]);

        $this->withUnencryptedCookie('starter_kit_appearance', 'dark')
            ->get('/missing-appearance-specimen')->assertNotFound()->assertSee('data-theme="dark"', false)
            ->assertDontSee('<script', false);
        $this->withUnencryptedCookie('starter_kit_appearance', 'invalid')
            ->get('/missing-appearance-specimen')->assertNotFound()->assertSee('data-theme="system"', false);
    }

    #[DataProvider('clientErrorStatuses')]
    public function test_client_errors_render_without_blade_or_an_optional_frontend_bundle(int $status, string $message): void
    {
        config(['app.debug' => false, 'app.react_workspace' => true]);
        app()->setLocale('id');
        $resolver = app('view.engine.resolver');
        $resolver->forget('blade');
        $resolver->register('blade', static function (): never {
            throw new \LogicException('Standalone 4xx documents must not resolve the Blade engine.');
        });
        $this->app->instance(Vite::class, (new Vite)->useBuildDirectory('absent-http-error-fixture'));

        Route::post('/client-error-fixture', fn () => abort($status, 'private diagnostic', ['Retry-After' => '10']));
        $response = $this->withUnencryptedCookie('starter_kit_appearance', 'dark')
            ->post('/client-error-fixture')
            ->assertStatus($status)->assertHeader('Retry-After', '10')
            ->assertSee('lang="id" data-theme="dark"', false)
            ->assertSee('content="noindex, nofollow"', false)
            ->assertSee($message)
            ->assertSee('href="'.url('/').'"', false)
            ->assertDontSee('private diagnostic')
            ->assertDontSee('<script', false)
            ->assertDontSee('<form', false);
        $this->assertNotEmpty($response->headers->get('X-Request-ID'));
        $response->assertSee((string) $response->headers->get('X-Request-ID'));
        $this->getJson('/missing-json-resource')->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')->assertDontSee('<html', false);
    }

    public function test_not_found_keeps_native_content_when_the_manifest_is_unreadable(): void
    {
        config(['app.debug' => false, 'app.react_workspace' => true]);
        $this->mock(Vite::class, function ($vite): void {
            $vite->shouldReceive('isRunningHot')->once()->andReturn(false);
            $vite->shouldReceive('asset')->once()->with('resources/js/pages/errors/http-error.js')
                ->andThrow(new \TypeError('Invalid asset manifest fixture.'));
        });

        $this->get('/missing-frontend-asset-page')->assertNotFound()
            ->assertSee('id="error-title"', false)->assertDontSee('<script', false);
    }

    #[DataProvider('clientErrorStatuses')]
    public function test_client_error_handoff_preserves_its_http_status_and_uses_a_same_origin_entry(int $status, string $message): void
    {
        config(['app.debug' => false, 'app.react_workspace' => true]);
        $this->mock(Vite::class, function ($vite): void {
            $vite->shouldReceive('isRunningHot')->once()->andReturn(false);
            $vite->shouldReceive('asset')->once()->with('resources/js/pages/errors/http-error.js')
                ->andReturn('https://assets.example.invalid/build/assets/http-error-fixture.js');
        });

        app()->setLocale('id');
        Route::get('/client-error-handoff', fn () => abort($status, 'private diagnostic', ['Retry-After' => '10']));
        $this->get('/client-error-handoff')->assertStatus($status)->assertHeader('Retry-After', '10')
            ->assertSee($message)->assertSee('"status":'.$status, false)
            ->assertSeeInOrder(['id="error-copy-native"', 'id="error-title"', 'id="http-error-data"', 'type="module" src="/build/assets/http-error-fixture.js"'], false)
            ->assertDontSee('private diagnostic')
            ->assertDontSee('assets.example.invalid')
            ->assertDontSee('workspace-react');
    }

    public function test_server_failures_render_without_blade_or_frontend_assets(): void
    {
        config(['app.debug' => false, 'app.react_workspace' => true]);
        app()->setLocale('id');
        $resolver = app('view.engine.resolver');
        $resolver->forget('blade');
        $resolver->register('blade', static function (): never {
            throw new \LogicException('Server errors must not need the Blade engine.');
        });
        $this->mock(Vite::class, function ($vite): void {
            $vite->shouldNotReceive('isRunningHot');
            $vite->shouldNotReceive('asset');
        });
        foreach ([500 => 'Terjadi kesalahan', 502 => 'Terjadi kesalahan', 503 => 'Sementara tidak tersedia'] as $status => $title) {
            Route::get('/server-error-'.$status, fn () => abort($status, 'private diagnostic', ['Retry-After' => '10']));
            $response = $this->withUnencryptedCookie('starter_kit_appearance', 'dark')
                ->get('/server-error-'.$status)->assertStatus($status)->assertHeader('Retry-After', '10')
                ->assertHeader('X-Robots-Tag', 'noindex')
                ->assertSee('lang="id" data-theme="dark"', false)
                ->assertSee('content="noindex, nofollow"', false)
                ->assertSee('HTTP '.$status)->assertSee($title)
                ->assertSee('href="'.url('/').'"', false)
                ->assertDontSee('<script', false)->assertDontSee('<link', false)->assertDontSee('private diagnostic');
            $reference = $response->headers->get('X-Request-ID');
            $this->assertNotEmpty($reference);
            $response->assertSee($reference);
        }
    }

    /** @return list<array{int, string}> */
    public static function clientErrorStatuses(): array
    {
        return array_values(array_filter(self::errorStatuses(), fn ($case) => $case[0] < 500));
    }

    #[DataProvider('errorStatuses')]
    public function test_native_error_pages_render_without_replaying_a_submission(int $status, string $message): void
    {
        config(['app.debug' => false]);
        app()->setLocale('id');
        Route::post('/error-fixture', fn () => abort($status, 'nonpublic-debug-message', ['Retry-After' => '10']));

        $response = $this->post('/error-fixture')
            ->assertStatus($status)
            ->assertHeader('Retry-After', '10')
            ->assertSee('lang="id"', false)
            ->assertSee('HTTP '.$status)
            ->assertSee($message)
            ->assertSee($status === 503 ? 'Coba lagi' : 'Kembali ke beranda')
            ->assertDontSee('nonpublic-debug-message')
            ->assertDontSee('<form', false)
            ->assertDontSee('<script', false)
            ->assertDontSee('fonts.googleapis.com');

        $this->assertNotEmpty($response->headers->get('X-Request-ID'));
        $response->assertSee((string) $response->headers->get('X-Request-ID'));
    }

    /** @return array<int, array{int, string}> */
    public static function errorStatuses(): array
    {
        return [
            [401, 'Autentikasi diperlukan.'],
            [402, 'Pembayaran diperlukan'],
            [403, 'Akses ditolak'],
            [404, 'Halaman tidak ditemukan'],
            [419, 'Halaman ini kedaluwarsa'],
            [429, 'Terlalu banyak permintaan'],
            [500, 'Terjadi kesalahan'],
            [503, 'Sementara tidak tersedia'],
            [418, 'Halaman tidak bisa dibuka'],
            [502, 'Terjadi kesalahan'],
        ];
    }

    public function test_error_page_renders_when_database_cache_or_storage_cannot_be_resolved(): void
    {
        config([
            'app.debug' => false,
            'database.default' => 'fixture-unavailable',
            'cache.default' => 'fixture-unavailable',
            'filesystems.default' => 'fixture-unavailable',
        ]);

        Route::get('/service-error/{service}', function (string $service): string {
            match ($service) {
                'database' => DB::connection(),
                'cache' => Cache::store(),
                'storage' => Storage::disk(),
            };

            return 'Unexpected successful service resolution';
        });

        foreach (['database', 'cache', 'storage'] as $service) {
            $this->get('/service-error/'.$service)
                ->assertStatus(500)
                ->assertSee('HTTP 500')
                ->assertDontSee('fixture-unavailable')
                ->assertDontSee('Unexpected successful service resolution');
        }
    }

    public function test_error_document_does_not_replace_json_response(): void
    {
        $this->getJson('/missing-json-resource')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertDontSee('<html', false);
    }

    public function test_account_notice_contains_the_same_action_in_html_and_plain_text(): void
    {
        app()->setLocale('id');

        $markdown = app(Markdown::class);
        $content = [
            'heading' => 'Atur ulang kata sandi',
            'messageText' => 'Abaikan email ini jika kamu tidak meminta perubahan.',
            'actionLabel' => 'Atur ulang kata sandi',
            'actionUrl' => 'https://example.invalid/account/reset',
        ];

        $html = $markdown->render('mail.account-notice', $content)->toHtml();
        $text = $markdown->renderText('mail.account-notice', $content)->toHtml();

        $this->assertStringContainsString('lang="id"', $html);
        $this->assertStringContainsString('#fffef9', $html);
        $this->assertStringContainsString('prefers-color-scheme: dark', $html);
        $this->assertStringNotContainsString('<style', $text);
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('Pemberitahuan akun', $html);
        $this->assertStringContainsString('Tautan cadangan', $text);

        foreach ([$html, $text] as $body) {
            $this->assertStringContainsString($content['heading'], $body);
            $this->assertStringContainsString($content['actionUrl'], $body);
            $this->assertStringContainsString('Jika tombol tidak berfungsi', $body);
        }
    }

    public function test_account_notice_mailable_builds_both_parts_in_the_recipient_locale(): void
    {
        app()->setLocale('en');
        $notice = new AccountNotice(
            subjectLine: 'Atur ulang kata sandi',
            heading: 'Atur ulang kata sandi',
            messageText: 'Abaikan email ini jika kamu tidak meminta perubahan.',
            actionLabel: 'Atur ulang kata sandi',
            actionUrl: 'https://example.invalid/account/reset',
        );

        $sent = Mail::mailer('array')->to('recipient@example.invalid')->send($notice->locale('id'));
        $this->assertNotNull($sent);
        $message = $sent->getSymfonySentMessage()->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $message);
        $this->assertSame('Atur ulang kata sandi', $message->getSubject());
        $this->assertStringContainsString('Plus Jakarta Sans', (string) $message->getHtmlBody());
        $this->assertStringContainsString('lang="id"', (string) $message->getHtmlBody());
        $this->assertStringContainsString('Tautan cadangan', (string) $message->getTextBody());
        $this->assertStringContainsString('https://example.invalid/account/reset', (string) $message->getTextBody());
        $this->assertSame('en', app()->getLocale());
    }

    public function test_account_notice_without_an_action_has_no_button_or_alternate_link(): void
    {
        $markdown = app(Markdown::class);
        $content = ['heading' => 'Account notice', 'messageText' => 'Your preferences were updated.'];

        $html = $markdown->render('mail.account-notice', $content)->toHtml();
        $text = $markdown->renderText('mail.account-notice', $content)->toHtml();

        $this->assertStringContainsString('Your preferences were updated.', $html);
        $this->assertStringContainsString('Your preferences were updated.', $text);
        $this->assertStringNotContainsString('class="button', $html);
        $this->assertStringNotContainsString('If the button', $text);
    }

    public function test_maintenance_template_can_be_rendered_without_a_request_reference(): void
    {
        app()->setLocale('en');

        $this->assertStringContainsString('Temporarily unavailable', view('errors.503')->render());
        $this->assertStringNotContainsString('Request reference', view('errors.503')->render());
    }
}
