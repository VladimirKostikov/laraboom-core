<?php

namespace LaraBoom\Tests\Unit\Concerns;

use LaraBoom\Attributes\Get;
use LaraBoom\Attributes\Post;
use LaraBoom\Attributes\Throttle;
use LaraBoom\Definition\Resource;
use LaraBoom\Tests\TestCase;

final class DiscoversHttpRoutesTest extends TestCase
{
    public function test_resource_methods_become_routes(): void
    {
        $resource = new class extends Resource
        {
            public function fields(): array
            {
                return [];
            }

            #[Get('export')]
            public function export(): string
            {
                return 'ok';
            }

            #[Post('stock/adjust', only: 'api', name: 'adjust')]
            public function adjust(): string
            {
                return 'ok';
            }
        };

        $routes = $resource->routes();

        $this->assertCount(2, $routes);
        $this->assertSame(['GET'], $routes[0]->methods);
        $this->assertSame('/export', $routes[0]->uri);
        $this->assertSame('export', $routes[0]->handler);
        $this->assertSame(['POST'], $routes[1]->methods);
        $this->assertSame('/stock/adjust', $routes[1]->uri);
        $this->assertSame(['api'], $routes[1]->middleware);
        $this->assertSame('adjust', $routes[1]->name);
    }

    public function test_throttle_attribute_adds_middleware(): void
    {
        $resource = new class extends Resource
        {
            public function fields(): array
            {
                return [];
            }

            #[Post('login', only: 'guest')]
            #[Throttle(10, 1)]
            public function login(): string
            {
                return 'ok';
            }
        };

        $routes = $resource->routes();

        $this->assertSame(['guest', 'throttle:10,1'], $routes[0]->middleware);
    }
}
