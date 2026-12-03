<?php

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// This synthetic request must not depend on or replace a deployment key.
$benchmarkKey = 'base64:'.base64_encode(random_bytes(32));
putenv('APP_KEY='.$benchmarkKey);
$_ENV['APP_KEY'] = $benchmarkKey;
$_SERVER['APP_KEY'] = $benchmarkKey;

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

if ($app->configurationIsCached()
    || config('database.default') !== 'sqlite'
    || config('database.connections.sqlite.database') !== ':memory:'
    || config('cache.default') !== 'array'
    || config('session.driver') !== 'array'
    || config('queue.default') !== 'sync') {
    fwrite(STDERR, "Refusing benchmark: require uncached config, in-memory SQLite, and array/sync stores.\n");
    exit(2);
}

$queryCount = 0;
$databaseTimeMs = 0.0;

DB::listen(function (QueryExecuted $query) use (&$queryCount, &$databaseTimeMs): void {
    $queryCount++;
    $databaseTimeMs += $query->time;
});

$kernel = $app->make(HttpKernel::class);
$request = Request::create('/', 'GET', [], [], [], ['HTTP_HOST' => 'localhost']);
$baselineMemoryUsed = memory_get_usage(false);
$baselineMemoryAllocated = memory_get_usage(true);
memory_reset_peak_usage();
$startedAt = hrtime(true);
$response = $kernel->handle($request);
$kernel->terminate($request, $response);
$latencyMs = (hrtime(true) - $startedAt) / 1_000_000;

$result = [
    'path' => '/',
    'status' => $response->getStatusCode(),
    'response_bytes' => strlen((string) $response->getContent()),
    'latency_ms' => round($latencyMs, 3),
    'peak_php_memory_used_bytes' => memory_get_peak_usage(false),
    'peak_php_memory_used_delta_bytes' => max(0, memory_get_peak_usage(false) - $baselineMemoryUsed),
    'peak_php_memory_allocated_bytes' => memory_get_peak_usage(true),
    'peak_php_memory_allocated_delta_bytes' => max(0, memory_get_peak_usage(true) - $baselineMemoryAllocated),
    'database_query_count' => $queryCount,
    'database_query_time_ms' => round($databaseTimeMs, 3),
];

echo json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT).PHP_EOL;

exit($response->getStatusCode() === 200 ? 0 : 1);
