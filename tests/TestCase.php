<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        self::ensureSafeDatabase($app);

        return $app;
    }

    public static function ensureSafeDatabase($app): void
    {
        $connection = $app['db']->connection();

        if ($app->configurationIsCached() || $connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== 'starter_kit_test') {
            throw new RuntimeException('Tests require an uncached MySQL connection to starter_kit_test.');
        }
    }
}
