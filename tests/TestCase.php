<?php

declare(strict_types=1);

namespace Vimatech\Comments\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as BaseTestCase;
use Vimatech\Comments\CommentsServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [CommentsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', $this->connectionUnderTest());
    }

    /**
     * SQLite in memory by default. Set COMMENTS_TEST_DRIVER (mysql, mariadb or pgsql)
     * and the matching COMMENTS_TEST_* variables to run the suite on a real engine.
     *
     * @return array<string, mixed>
     */
    private function connectionUnderTest(): array
    {
        $driver = env('COMMENTS_TEST_DRIVER');

        if (! is_string($driver) || $driver === '') {
            return ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true];
        }

        return [
            'driver' => $driver,
            'host' => env('COMMENTS_TEST_HOST', '127.0.0.1'),
            'port' => env('COMMENTS_TEST_PORT'),
            'database' => env('COMMENTS_TEST_DATABASE', 'comments'),
            'username' => env('COMMENTS_TEST_USERNAME', 'comments'),
            'password' => env('COMMENTS_TEST_PASSWORD', 'comments'),
            'charset' => $driver === 'pgsql' ? 'utf8' : 'utf8mb4',
            'prefix' => '',
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        // A real engine keeps its tables between tests, unlike SQLite in memory.
        if (env('COMMENTS_TEST_DRIVER')) {
            Schema::dropAllTables();
        }

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        foreach (['users', 'workspaces'] as $name) {
            Schema::create($name, function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->timestamps();
            });
        }

        foreach (['projects', 'tasks'] as $name) {
            Schema::create($name, function (Blueprint $table): void {
                $table->id();
                $table->foreignId('workspace_id')->nullable();
                $table->string('name');
                $table->timestamps();
            });
        }

        foreach (['uuid_users', 'uuid_projects', 'ulid_users', 'ulid_projects'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name): void {
                str_starts_with($name, 'uuid') ? $table->uuid('id')->primary() : $table->ulid('id')->primary();
                $table->string('name');
                $table->timestamps();
            });
        }
    }
}
