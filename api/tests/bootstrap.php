<?php

foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'starter_kit_test', 'DB_URL' => ''] as $key => $value) {
    putenv("$key=$value");
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
if ($app->configurationIsCached()) {
    throw new RuntimeException('Tests require uncached configuration. Run php artisan config:clear first.');
}
