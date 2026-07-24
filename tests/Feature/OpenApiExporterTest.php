<?php

namespace LaraBoom\Tests\Feature;

use LaraBoom\OpenApi\OpenApiExporter;
use LaraBoom\Tests\Fixtures\Category;
use LaraBoom\Tests\Fixtures\Widget;
use LaraBoom\Tests\TestCase;

final class OpenApiExporterTest extends TestCase
{
    public function test_exports_crud_and_components(): void
    {
        $this->registerResource(new Category);
        $this->registerResource(new Widget);

        $doc = $this->app->make(OpenApiExporter::class)->document();

        $this->assertSame('3.0.3', $doc['openapi']);
        $this->assertArrayHasKey('/api/categories', $doc['paths']);
        $this->assertArrayHasKey('get', $doc['paths']['/api/categories']);
        $this->assertArrayHasKey('Categories', $doc['components']['schemas']);
        $this->assertArrayHasKey('WidgetsInput', $doc['components']['schemas']);
        $this->assertStringContainsString('openapi:', $this->app->make(OpenApiExporter::class)->yaml());
    }

    public function test_openapi_command(): void
    {
        $this->registerResource(new Category);

        $this->artisan('openapi', ['--json' => true])
            ->assertSuccessful();
    }
}
