<?php

namespace Tests\Unit\Foundation;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Process\Process;

class TestDatabaseSafetyTest extends TestCase
{
    public function test_resolved_unintended_database_is_rejected_without_connecting(): void
    {
        $marker = tempnam(sys_get_temp_dir(), 'starter-kit-target-');
        file_put_contents($marker, 'untouched');
        $app = require dirname(__DIR__, 3).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        try {
            foreach ([
                ['sqlite', ['driver' => 'sqlite', 'database' => $marker]],
                ['mysql', ['driver' => 'mysql', 'database' => 'unintended']],
                ['mysql', ['driver' => 'mysql', 'database' => 'starter_kit_test', 'url' => 'mysql://localhost/unintended']],
                ['mysql', ['driver' => 'mysql', 'database' => 'starter_kit_test', 'read' => [], 'write' => ['database' => 'unintended']]],
            ] as [$name, $config]) {
                $app['db']->purge($name);
                $app['config']->set('database.default', $name);
                $app['config']->set('database.connections.'.$name, $config);
                $rejected = false;
                try {
                    \Tests\TestCase::ensureSafeDatabase($app);
                } catch (RuntimeException $exception) {
                    $rejected = true;
                    $this->assertStringContainsString('starter_kit_test', $exception->getMessage());
                }
                $this->assertTrue($rejected, 'An unintended target was accepted.');
                $this->assertSame('untouched', file_get_contents($marker));
            }
        } finally {
            HandleExceptions::flushState($this);
            unlink($marker);
        }
    }

    public function test_cached_configuration_is_rejected_by_test_entry_points(): void
    {
        $directory = sys_get_temp_dir().'/starter-kit-safety-'.bin2hex(random_bytes(8));
        mkdir($directory);
        $cache = $directory.'/config.php';
        $marker = $directory.'/unintended-target';
        file_put_contents($marker, 'untouched');
        $process = new Process([PHP_BINARY, 'artisan', 'config:cache'], dirname(__DIR__, 3), ['APP_CONFIG_CACHE' => $cache]);
        $process->mustRun();
        $config = require $cache;
        $config['database']['default'] = 'sqlite';
        $config['database']['connections']['sqlite']['database'] = $marker;
        file_put_contents($cache, '<?php return '.var_export($config, true).';');

        try {
            foreach ([['vendor/bin/phpunit'], [PHP_BINARY, 'artisan', 'test', '--without-tty'], ['composer', 'test', '--', '--without-tty']] as $command) {
                $process = new Process($command, dirname(__DIR__, 3), ['APP_CONFIG_CACHE' => $cache]);
                $process->run();
                $this->assertNotSame(0, $process->getExitCode());
                $this->assertStringContainsString('Tests require uncached configuration', $process->getOutput().$process->getErrorOutput());
                $this->assertSame('untouched', file_get_contents($marker));
            }
        } finally {
            unlink($cache);
            unlink($marker);
            rmdir($directory);
        }
    }
}
