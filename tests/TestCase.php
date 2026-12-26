<?php

namespace CompertMe\LaravelPasswordPolicy\Tests;

use CompertMe\LaravelPasswordPolicy\PasswordPolicyServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [PasswordPolicyServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        // The MySQL and PostgreSQL CI jobs set DB_CONNECTION; everything else runs on SQLite in memory.
        if (! in_array(getenv('DB_CONNECTION'), ['mysql', 'pgsql'], true)) {
            $app['config']->set('database.default', 'testing');
            $app['config']->set('database.connections.testing.foreign_key_constraints', true);
        }

        $app['config']->set('hashing.bcrypt.rounds', 4);

        // The live check runs on the web middleware group, which encrypts cookies.
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadLaravelMigrations();
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function setUp(): void
    {
        parent::setUp();

        // The published config has the breach check on: no test reaches the real API.
        fakeRange(rangeAnswer('no-password-matches-this-line', 0));
    }
}
