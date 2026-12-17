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
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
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
