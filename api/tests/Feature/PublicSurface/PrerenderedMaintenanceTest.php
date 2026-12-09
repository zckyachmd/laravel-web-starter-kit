<?php

namespace Tests\Feature\PublicSurface;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PrerenderedMaintenanceTest extends TestCase
{
    public function test_html_maintenance_response_is_generated_without_blade_and_works_before_composer(): void
    {
        $files = new Filesystem;
        $fixture = sys_get_temp_dir().'/starter-kit-maintenance-'.bin2hex(random_bytes(8));
        $storage = $this->app->storagePath();
        $server = null;

        try {
            $files->ensureDirectoryExists($fixture.'/public');
            $files->ensureDirectoryExists($fixture.'/storage/framework/views');
            $files->copy(public_path('index.php'), $fixture.'/public/index.php');

            // Confine Artisan's maintenance artifacts to a disposable installation.
            $this->app->useStoragePath($fixture.'/storage');
            $this->assertSame($fixture.'/storage/framework/down', storage_path('framework/down'));
            config([
                'app.maintenance.driver' => 'file',
                'app.debug' => false,
                'view.compiled' => $fixture.'/storage/framework/views',
            ]);
            app()->setLocale('id');

            $resolver = app('view.engine.resolver');
            $resolver->forget('blade');
            $resolver->register('blade', static function (): never {
                throw new \LogicException('Artisan must be able to prerender the 503 without Blade.');
            });

            $this->artisan('down', ['--render' => 'errors.503', '--retry' => 60])->assertSuccessful();
            $this->assertFileExists($fixture.'/storage/framework/maintenance.php');
            $this->assertFileExists($fixture.'/storage/framework/down');
            $this->assertDirectoryDoesNotExist($fixture.'/vendor');
            $this->assertDirectoryDoesNotExist($fixture.'/bootstrap');
            $this->assertDirectoryDoesNotExist($fixture.'/public/build');

            $address = null;
            $server = new Process([PHP_BINARY, '-S', '127.0.0.1:0', '-t', 'public'], $fixture);
            $server->setTimeout(5);
            $server->start();
            $ready = $server->waitUntil(function (string $type, string $output) use (&$address): bool {
                if (preg_match('/Development Server \(http:\/\/(127\.0\.0\.1:\d+)\) started/', $output, $match) !== 1) {
                    return false;
                }

                $address = $match[1];

                return true;
            });
            $this->assertTrue($ready);
            $this->assertIsString($address);

            $context = stream_context_create(['http' => ['ignore_errors' => true, 'header' => 'Accept: text/html', 'timeout' => 5]]);
            $html = file_get_contents('http://'.$address.'/maintenance-probe', context: $context);
            $headers = http_get_last_response_headers();

            $this->assertIsArray($headers);
            $this->assertMatchesRegularExpression('/^HTTP\/\d\.\d 503\b/', $headers[0]);
            $this->assertContains('retry-after: 60', array_map(strtolower(...), $headers));
            $this->assertIsString($html);
            $this->assertStringContainsString('lang="id"', $html);
            $this->assertStringContainsString('content="noindex, nofollow"', $html);
            $this->assertStringContainsString('HTTP 503', $html);
            $this->assertStringContainsString('Sementara tidak tersedia', $html);
            $this->assertStringContainsString('href="'.url('/').'"', $html);
            $this->assertStringContainsString('Coba lagi', $html);
            $this->assertDoesNotMatchRegularExpression('/<(?:script|form|link)\b/i', $html);
            $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        } finally {
            $server?->stop();
            $this->app->useStoragePath($storage);
            $files->deleteDirectory($fixture);
        }
    }
}
