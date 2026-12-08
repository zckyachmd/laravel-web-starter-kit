<?php

namespace Tests\Unit\Foundation;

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

    public function test_http_probe_requires_unambiguous_owned_listener_metadata(): void
    {
        $errorCode = 0;
        $errorMessage = '';
        $listener = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
        $this->assertIsResource($listener, $errorMessage);

        $address = stream_socket_get_name($listener, false);
        $this->assertIsString($address);
        $port = substr($address, strrpos($address, ':') + 1);

        file_put_contents($this->directory.'/php', <<<'SH'
#!/bin/sh
if [ "$1" = "-r" ]; then
    exit 0
fi
for argument do
    case "$argument" in
        *benchmark-foundation-request.php)
            printf '{"status":200}\n'
            exit 0
            ;;
        serve)
            printf '%s\n' "$@" > "$BENCH_SERVER_ARGS"
            case "$BENCH_SERVER_MODE" in
                bind-failure)
                    printf 'Failed to listen on 127.0.0.1:%s (reason: Address already in use)\n' "$BENCH_PORT" >&2
                    exit 1
                    ;;
                delayed-bind-diagnostic)
                    exit 1
                    ;;
            esac
            printf '%s\n' "$$" > "$BENCH_SERVER_PID"
            printf 'Server running on [http://127.0.0.1:%s]\n' "$BENCH_PORT" >&2
            exec "$BENCH_REAL_PHP" -r '$gate = fopen($argv[1], "c"); flock($gate, LOCK_EX);' "$BENCH_SERVER_GATE"
            ;;
    esac
done
exit 97
SH);
        file_put_contents($this->directory.'/grep', <<<'SH'
#!/bin/sh
case "$*" in
    *'Failed to listen on'*)
        "$BENCH_REAL_GREP" "$@"
        result=$?
        if [ "$BENCH_SERVER_MODE" = delayed-bind-diagnostic ] && [ ! -e "$BENCH_GREP_MARKER" ]; then
            : > "$BENCH_GREP_MARKER"
            for argument do
                log_file="$argument"
            done
            printf '%s\n' "$log_file" > "$BENCH_SERVER_LOG_PATH"
        fi
        exit "$result"
        ;;
    *)
        exec "$BENCH_REAL_GREP" "$@"
        ;;
esac
SH);
        file_put_contents($this->directory.'/bash-env', <<<'SH'
kill() {
    if [ "$1" = "-0" ] && [ "$BENCH_SERVER_MODE" = delayed-bind-diagnostic ] && [ -e "$BENCH_GREP_MARKER" ] && [ ! -e "$BENCH_KILL_MARKER" ]; then
        : > "$BENCH_KILL_MARKER"
        log_file=$(cat "$BENCH_SERVER_LOG_PATH")
        printf 'Failed to listen on 127.0.0.1:%s (reason: Address already in use)\n' "$BENCH_PORT" >> "$log_file"
        return 1
    fi
    builtin kill "$@"
}
SH);
        file_put_contents($this->directory.'/ss', <<<'SH'
#!/bin/sh
server_pid=$(cat "$BENCH_SERVER_PID")
case "$BENCH_SS_MODE" in
    foreign-listener)
        printf 'LISTEN 0 4096 127.0.0.1:%s 0.0.0.0:* users:(("php",pid=%s,fd=5))\n' "$BENCH_PORT" "$BENCH_FOREIGN_PID"
        ;;
    multiple-pids)
        printf 'LISTEN 0 4096 127.0.0.1:%s 0.0.0.0:* users:(("php",pid=%s,fd=5),("php",pid=%s,fd=6))\n' "$BENCH_PORT" "$BENCH_FOREIGN_PID" "$server_pid"
        ;;
    missing-pid-row)
        printf 'LISTEN 0 4096 127.0.0.1:%s 0.0.0.0:* users:(("php",pid=%s,fd=5))\n' "$BENCH_PORT" "$server_pid"
        printf 'LISTEN 0 4096 127.0.0.1:%s 0.0.0.0:*\n' "$BENCH_PORT"
        ;;
    owned-listener)
        printf 'LISTEN 0 4096 127.0.0.1:%s 0.0.0.0:* users:(("php",pid=%s,fd=5))\n' "$BENCH_PORT" "$server_pid"
        ;;
    inspection-failure)
        exit 1
        ;;
esac
SH);
        file_put_contents($this->directory.'/curl', <<<'SH'
#!/bin/sh
printf 'called\n' >> "$BENCH_CURL_MARKER"
printf '200'
exit 0
SH);
        file_put_contents($this->directory.'/ab', <<<'SH'
#!/bin/sh
printf 'called\n' >> "$BENCH_AB_MARKER"
exit 99
SH);
        chmod($this->directory.'/php', 0755);
        chmod($this->directory.'/grep', 0755);
        chmod($this->directory.'/ss', 0755);
        chmod($this->directory.'/curl', 0755);
        chmod($this->directory.'/ab', 0755);

        $root = dirname(__DIR__, 3);
        $serverGate = fopen($this->directory.'/server-gate', 'c');
        $this->assertIsResource($serverGate);
        $this->assertTrue(flock($serverGate, LOCK_EX | LOCK_NB));
        foreach (['bind-failure', 'delayed-bind-diagnostic', 'foreign-listener', 'multiple-pids', 'missing-pid-row', 'inspection-failure', 'owned-listener'] as $mode) {
            $curlMarker = $this->directory.'/'.$mode.'-curl-called';
            $abMarker = $this->directory.'/'.$mode.'-ab-called';
            $serverArgs = $this->directory.'/'.$mode.'-server-args';
            $serverPid = $this->directory.'/'.$mode.'-server-pid';
            $process = new Process(['/bin/bash', $root.'/scripts/benchmark-foundation-http.sh'], $root, [
                'BENCH_AB_MARKER' => $abMarker,
                'BENCH_CURL_MARKER' => $curlMarker,
                'BENCH_PORT' => $port,
                'BENCH_REAL_PHP' => PHP_BINARY,
                'BENCH_REQUESTS' => '1',
                'BENCH_SERVER_GATE' => $this->directory.'/server-gate',
                'BENCH_SERVER_ARGS' => $serverArgs,
                'BENCH_SERVER_PID' => $serverPid,
                'BENCH_SERVER_LOG_PATH' => $this->directory.'/'.$mode.'-server-log-path',
                'BENCH_SERVER_MODE' => $mode,
                'BENCH_FOREIGN_PID' => (string) getmypid(),
                'BENCH_GREP_MARKER' => $this->directory.'/'.$mode.'-grep-called',
                'BENCH_KILL_MARKER' => $this->directory.'/'.$mode.'-kill-called',
                'BENCH_REAL_GREP' => exec('command -v grep'),
                'BENCH_SS_MODE' => $mode,
                'OSTYPE' => 'linux',
                'PATH' => $this->directory.PATH_SEPARATOR.getenv('PATH'),
                'BASH_ENV' => $this->directory.'/bash-env',
            ]);
            $process->setTimeout(10);
            $process->run();
            if ($mode === 'delayed-bind-diagnostic') {
                $this->assertFileExists($this->directory.'/'.$mode.'-grep-called', $process->getErrorOutput());
                $this->assertFileExists($this->directory.'/'.$mode.'-kill-called', $process->getErrorOutput());
                $this->assertStringContainsString('Address already in use', $process->getErrorOutput());
            }

            if ($mode === 'owned-listener') {
                $this->assertSame(99, $process->getExitCode(), $process->getErrorOutput());
                $this->assertFileExists($curlMarker);
                $this->assertFileExists($abMarker);
            } else {
                $this->assertSame(1, $process->getExitCode(), $process->getErrorOutput());
                if (in_array($mode, ['bind-failure', 'delayed-bind-diagnostic'], true)) {
                    $this->assertStringContainsString('could not bind the benchmark port', $process->getErrorOutput());
                } else {
                    $this->assertStringContainsString('does not exclusively own port', $process->getErrorOutput());
                }
                $this->assertFileDoesNotExist($curlMarker);
                $this->assertFileDoesNotExist($abMarker);
            }
            $this->assertFileExists($serverArgs);
            $arguments = file_get_contents($serverArgs);
            $this->assertStringContainsString('--tries=1', $arguments);
            $this->assertStringContainsString('--no-reload', $arguments);
            $this->assertStringContainsString('--port='.$port, $arguments);
            $this->assertSame($address, stream_socket_get_name($listener, false));
        }

        flock($serverGate, LOCK_UN);
        fclose($serverGate);
        fclose($listener);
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

        $root = dirname(__DIR__, 3);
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
