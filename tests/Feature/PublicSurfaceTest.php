<?php

namespace Tests\Feature;

use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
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
            ->assertSee(route('public.sign-in'));

        $this->get(route('public.sign-in'))
            ->assertStatus(503)
            ->assertSee('Layanan masuk belum tersedia.')
            ->assertDontSee('<form', false);

        Route::get('/fixture-login', fn () => 'Login')->name('login');
        Route::getRoutes()->refreshNameLookups();

        $this->get('/')->assertOk()->assertSee(route('login'));
        $this->get(route('public.sign-in'))->assertRedirectToRoute('login');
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
            ->assertSee('Kembali ke beranda')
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

        foreach ([$html, $text] as $body) {
            $this->assertStringContainsString($content['heading'], $body);
            $this->assertStringContainsString($content['actionUrl'], $body);
            $this->assertStringContainsString('Jika tombol tidak berfungsi', $body);
        }
    }

    public function test_maintenance_template_can_be_rendered_without_a_request_reference(): void
    {
        app()->setLocale('en');

        $this->assertStringContainsString('Temporarily unavailable', view('errors.503')->render());
        $this->assertStringNotContainsString('Request reference', view('errors.503')->render());
    }
}
