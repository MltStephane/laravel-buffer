<?php

namespace Mltstephane\LaravelBuffer\Tests;

use Illuminate\Support\Facades\Schema;
use Mltstephane\LaravelBuffer\BufferServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            BufferServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('buffer.api_key', 'test-api-key');
        $app['config']->set('buffer.base_url', 'https://api.buffer.com');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    /**
     * Create the package tables from the migration stubs so the tests
     * exercise the exact schema that gets published. Order matters:
     * buffer_publications must exist before buffer_posts references it.
     */
    protected function defineDatabaseMigrations(): void
    {
        $migrations = [
            'create_buffer_posts_table',
            'create_buffer_publications_table',
            'add_publication_id_to_buffer_posts_table',
        ];

        foreach ($migrations as $name) {
            $migration = require __DIR__.'/../database/migrations/'.$name.'.php.stub';
            $migration->up();
        }
    }
}
