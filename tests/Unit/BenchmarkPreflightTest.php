<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class BenchmarkPreflightTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/benchmark-preflight-'.bin2hex(random_bytes(8));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $path) {
            unlink($path);
        }
        rmdir($this->directory);

        parent::tearDown();
    }

    public function test_config_cache_override_is_rejected_before_the_main_script_runs(): void
    {
        $cache = $this->directory.'/cached-config.php';
        file_put_contents($cache, "<?php return ['marker' => 'untouched'];");

        $process = $this->runPreflight([
            'APP_CONFIG_CACHE' => $cache,
            'DB_URL' => '',
        ]);

        $this->assertSame(2, $process->getExitCode());
        $this->assertStringContainsString('cached Laravel configuration detected', $process->getErrorOutput());
        $this->assertStringNotContainsString('main-reached', $process->getOutput());
        $this->assertSame("<?php return ['marker' => 'untouched'];", file_get_contents($cache));
    }

    public function test_non_memory_database_url_is_rejected_before_the_main_script_runs(): void
    {
        $process = $this->runPreflight([
            'APP_CONFIG_CACHE' => $this->directory.'/not-created.php',
            'DB_URL' => 'mysql://benchmark.invalid/marker',
        ]);

        $this->assertSame(2, $process->getExitCode());
        $this->assertStringContainsString('DB_URL must be empty', $process->getErrorOutput());
        $this->assertStringNotContainsString('main-reached', $process->getOutput());
        $this->assertFileDoesNotExist($this->directory.'/not-created.php');
    }

    private function runPreflight(array $overrides): Process
    {
        $environment = array_merge([
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
            'LOG_CHANNEL' => 'stderr',
            'LOG_DEPRECATIONS_CHANNEL' => 'stderr',
            'LOG_LEVEL' => 'warning',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
        ], $overrides);

        $root = dirname(__DIR__, 2);
        $preflight = $root.'/scripts/benchmark-preflight.php';
        $main = $this->directory.'/main.php';
        file_put_contents($main, '<?php echo "main-reached";');
        $process = new Process([
            PHP_BINARY,
            '-d',
            'auto_prepend_file='.$preflight,
            $main,
        ], $root, $environment);
        $process->run();

        return $process;
    }
}
