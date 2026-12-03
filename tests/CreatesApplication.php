<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        if ($app->configurationIsCached()) {
            throw new RuntimeException('Clear the configuration cache before running tests.');
        }

        $app->make(Kernel::class)->bootstrap();

        $config = $app->make('config');

        if (! $app->environment('testing')
            || $config->get('database.default') !== 'mysql'
            || $config->get('database.connections.mysql.database') !== 'simpeg_test'
            || $config->get('database.connections.mysql.url')
        ) {
            throw new RuntimeException('Tests require the dedicated MySQL schema simpeg_test and an unset DATABASE_URL.');
        }

        return $app;
    }
}
