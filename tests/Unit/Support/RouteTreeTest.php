<?php

namespace LaraBoom\Tests\Unit\Support;

use LaraBoom\Support\RouteTree;
use LaraBoom\Tests\TestCase;
use function LaraBoom\Author\Get;
use function LaraBoom\Author\Group;
use function LaraBoom\Author\Post;

final class RouteTreeTest extends TestCase
{
    public function test_flattens_groups_with_prefix_middleware_and_names(): void
    {
        $routes = RouteTree::flatten([
            Get('export', do: 'export'),
            Group('stock', [
                Post('adjust', do: 'adjust'),
            ], only: 'auth', name: 'stock'),
        ]);

        $this->assertCount(2, $routes);
        $this->assertSame('/export', $routes[0]->uri);
        $this->assertSame('export', $routes[0]->name);
        $this->assertSame('/stock/adjust', $routes[1]->uri);
        $this->assertSame(['auth'], $routes[1]->middleware);
        $this->assertSame('stock.adjust', $routes[1]->name);
    }
}
