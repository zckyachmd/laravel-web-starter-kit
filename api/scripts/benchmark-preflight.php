<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Support\Env;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;

$root = dirname(__DIR__);

require_once $root.'/vendor/autoload.php';

$setEnvironment = static function (string $key, string $value): void {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
};

$refuse = static function (string $reason): never {
    fwrite(STDERR, "Benchmark preflight refused: {$reason}.\n");
    exit(2);
};

foreach ([
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
    'LOG_CHANNEL' => 'stderr',
    'LOG_DEPRECATIONS_CHANNEL' => 'stderr',
    'LOG_LEVEL' => 'warning',
    'LOG_STDERR_FORMATTER' => JsonFormatter::class,
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
] as $key => $value) {
    $setEnvironment($key, $value);
}

$application = new Application($root);
$defaultConfigCache = $application->bootstrapPath('cache/config.php');

if (is_file($defaultConfigCache) || is_file($application->getCachedConfigPath())) {
    $refuse('cached Laravel configuration detected');
}

(new LoadEnvironmentVariables)->bootstrap($application);

if (is_file($defaultConfigCache) || is_file($application->getCachedConfigPath())) {
    $refuse('cached Laravel configuration detected');
}

$databaseUrl = Env::get('DB_URL');
if ($databaseUrl !== null && trim((string) $databaseUrl) !== '') {
    $refuse('DB_URL must be empty for an in-memory benchmark');
}

$setEnvironment('DB_URL', '');
$database = require $root.'/config/database.php';
$cache = require $root.'/config/cache.php';
$session = require $root.'/config/session.php';
$queue = require $root.'/config/queue.php';
$logging = require $root.'/config/logging.php';

if ($database['default'] !== 'sqlite'
    || $database['connections']['sqlite']['database'] !== ':memory:'
    || ! in_array($database['connections']['sqlite']['url'], [null, ''], true)
    || $cache['default'] !== 'array'
    || $session['driver'] !== 'array'
    || $queue['default'] !== 'sync'
    || $logging['default'] !== 'stderr'
    || $logging['deprecations']['channel'] !== 'stderr'
    || ($logging['channels']['stderr']['driver'] ?? null) !== 'monolog'
    || ($logging['channels']['stderr']['handler'] ?? null) !== StreamHandler::class
    || ($logging['channels']['stderr']['handler_with']['stream'] ?? null) !== 'php://stderr') {
    $refuse('resolved database, store, queue or logging configuration is not isolated');
}
