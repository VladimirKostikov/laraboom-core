<?php

namespace LaraBoom\Tests;

use Illuminate\Support\Facades\Schema;
use LaraBoom\Contracts\ResourceDefinition;
use LaraBoom\LaraBoomServiceProvider;
use LaraBoom\Registry\ResourceRegistry;
use LaraBoom\Schema\SchemaSynchronizer;
use Laravel\Sanctum\SanctumServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            LaraBoomServiceProvider::class,
            SanctumServiceProvider::class,
        ];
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
        $app['config']->set('app.key', 'base64:2fl+KtvkdphvQyE8/qAm8OOKH7cYpJ7pZ0n1mQnH5pE=');
    }

    protected function registerResource(ResourceDefinition $definition): ResourceDefinition
    {
        $this->app->make(ResourceRegistry::class)->register($definition);

        return $definition;
    }

    protected function syncResource(ResourceDefinition $definition): array
    {
        $this->registerResource($definition);

        return $this->app->make(SchemaSynchronizer::class)->syncDefinition($definition);
    }

    protected function dropTable(string $table): void
    {
        Schema::dropIfExists($table);
    }
}
